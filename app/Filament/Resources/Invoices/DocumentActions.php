<?php

namespace App\Filament\Resources\Invoices;

use App\Filament\Forms\CameraCapture;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Setting;
use App\Services\DocumentMailer;
use App\Support\CapturedImage;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class DocumentActions
{
    protected static function can(string $permission, Invoice $record): bool
    {
        return (bool) auth()->user()?->can($permission, $record);
    }

    public static function pdf(): Action
    {
        return Action::make('pdf')
            ->label('Télécharger PDF')
            ->icon('heroicon-o-arrow-down-tray')
            ->color('gray')
            ->url(fn (Invoice $record) => route('documents.pdf', $record), shouldOpenInNewTab: true);
    }

    public static function issue(): Action
    {
        return Action::make('issue')
            ->label('Valider la facture')
            ->icon('heroicon-o-check-badge')
            ->color('success')
            ->visible(fn (Invoice $record) => ! $record->isProforma() && $record->status === 'draft' && static::can('update', $record))
            ->requiresConfirmation()
            ->modalHeading('Valider la facture ?')
            ->modalDescription('La facture ne pourra plus être modifiée et les quantités seront retirées du stock.')
            ->action(function (Invoice $record, Action $action) {
                try {
                    $record->issue();
                    Notification::make()->success()->title('Facture validée')->body('Le stock a été mis à jour.')->send();
                } catch (RuntimeException $e) {
                    Notification::make()->danger()->title('Validation impossible')->body($e->getMessage())->persistent()->send();
                    $action->halt();
                }
            });
    }

    public static function addPayment(): Action
    {
        return Action::make('addPayment')
            ->label('Enregistrer un paiement')
            ->icon('heroicon-o-banknotes')
            ->color('success')
            ->visible(fn (Invoice $record) => ! $record->isProforma() && $record->status === 'issued' && $record->payment_status !== 'paid' && static::can('update', $record))
            ->modalWidth('md')
            ->schema([
                TextInput::make('amount')->label('Montant')->numeric()->required()->minValue(0.01)
                    ->default(fn (Invoice $record) => $record->balance)
                    ->maxValue(fn (Invoice $record) => $record->balance)
                    ->suffix(fn (Invoice $record) => $record->currency),
                DatePicker::make('paid_at')->label('Date du paiement')->required()->default(now())->native(false)->displayFormat('d/m/Y'),
                Select::make('method')->label('Mode de paiement')->options(Payment::METHODS)->default('cash')->required(),
                TextInput::make('reference')->label('Référence (n° virement, reçu…)'),
                Textarea::make('note')->label('Note')->rows(2),
            ])
            ->action(function (Invoice $record, array $data) {
                $record->payments()->create($data);
                $record->refresh();
                Notification::make()->success()->title('Paiement enregistré')
                    ->body('Statut : '.Invoice::PAYMENT_STATUSES[$record->payment_status].' — reste '.$record->money($record->balance))->send();
            });
    }

    public static function sendEmail(): Action
    {
        return Action::make('sendEmail')
            ->label('Envoyer par e-mail')
            ->icon('heroicon-o-paper-airplane')
            ->color('info')
            ->visible(fn (Invoice $record) => $record->status !== 'cancelled' && static::can('view', $record) && (auth()->user()?->can('Send:Invoice') || auth()->user()?->hasRole('super_admin')))
            ->modalWidth('2xl')
            ->fillForm(fn (Invoice $record) => [
                'to' => $record->company?->recipient_email,
                'cc' => $record->company?->contact_email !== $record->company?->recipient_email ? $record->company?->contact_email : null,
                'subject' => $record->document_label.' '.$record->number.' — '.Setting::get('company_name'),
                'message' => DocumentMailer::defaultMessage($record),
                'attach_dgi' => (bool) $record->dgi_file,
            ])
            ->schema([
                TextInput::make('to')->label('Destinataire')->email()->required(),
                TextInput::make('cc')->label('Copie (CC)')->helperText('Plusieurs adresses séparées par des virgules.'),
                TextInput::make('subject')->label('Objet')->required(),
                Textarea::make('message')->label('Message')->rows(8)->required(),
                Toggle::make('attach_dgi')->label('Joindre la facture normalisée DGI')
                    ->visible(fn (Invoice $record) => (bool) $record->dgi_file),
            ])
            ->modalSubmitActionLabel('Envoyer')
            ->action(function (Invoice $record, array $data, Action $action) {
                try {
                    app(DocumentMailer::class)->send($record, $data['to'], $data['cc'] ?? null, $data['subject'], $data['message'], (bool) ($data['attach_dgi'] ?? false));
                    Notification::make()->success()->title('E-mail envoyé')->body('Envoyé à '.$data['to'])->send();
                } catch (Throwable $e) {
                    report($e);
                    Notification::make()->danger()->title('Échec de l\'envoi')->body($e->getMessage())->persistent()->send();
                    $action->halt();
                }
            });
    }

    public static function attachDgi(): Action
    {
        return Action::make('attachDgi')
            ->label(fn (Invoice $record) => $record->dgi_file ? 'Remplacer la facture DGI' : 'Joindre la facture DGI')
            ->icon('heroicon-o-document-check')
            ->color('warning')
            ->visible(fn (Invoice $record) => ! $record->isProforma() && $record->status !== 'cancelled' && static::can('update', $record))
            ->modalWidth('lg')
            ->modalDescription('Ajoutez la facture normalisée émise par la DGI : importez un PDF ou une photo, ou photographiez-la directement.')
            ->fillForm(fn (Invoice $record) => ['dgi_number' => $record->dgi_number])
            ->schema([
                TextInput::make('dgi_number')->label('N° de la facture normalisée'),
                FileUpload::make('dgi_file')->label('Importer un PDF ou une photo')
                    ->disk('local')->directory('dgi')->visibility('private')
                    ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp', 'image/heic'])
                    ->maxSize(10240)
                    ->requiredWithout('dgi_capture')
                    ->validationMessages(['required_without' => 'Importez un fichier ou prenez une photo de la facture.']),
                CameraCapture::make('dgi_capture')->label('Ou photographier la facture')
                    ->buttonLabel('Prendre une photo')->maxDimension(2200),
            ])
            ->action(function (Invoice $record, array $data) {
                if ($captured = CapturedImage::store($data['dgi_capture'] ?? null, 'local', 'dgi', 'dgi-'.$record->number)) {
                    if (filled($data['dgi_file'] ?? null)) {
                        Storage::disk('local')->delete($data['dgi_file']);
                    }
                    $data['dgi_file'] = $captured;
                }
                if ($record->dgi_file && $record->dgi_file !== $data['dgi_file']) {
                    Storage::disk('local')->delete($record->dgi_file);
                }
                $record->update([
                    'dgi_number' => $data['dgi_number'] ?? null,
                    'dgi_file' => $data['dgi_file'],
                    'dgi_attached_at' => now(),
                ]);
                Notification::make()->success()->title('Facture DGI jointe')->send();
            });
    }

    public static function cancel(): Action
    {
        return Action::make('cancel')
            ->label(fn (Invoice $record) => $record->isProforma() ? 'Annuler la proforma' : 'Annuler la facture')
            ->icon('heroicon-o-x-circle')
            ->color('danger')
            ->visible(fn (Invoice $record) => ! in_array($record->status, ['cancelled', 'converted']) && (float) $record->amount_paid <= 0 && static::can('update', $record))
            ->requiresConfirmation()
            ->modalDescription(fn (Invoice $record) => ! $record->isProforma() && $record->status === 'issued'
                ? 'Les quantités seront remises en stock. Cette action est définitive.'
                : 'Cette action est définitive.')
            ->action(function (Invoice $record) {
                $record->cancel();
                Notification::make()->success()->title('Document annulé')->send();
            });
    }

    public static function proformaStatus(string $status): Action
    {
        return Action::make('mark_'.$status)
            ->label($status === 'accepted' ? 'Marquer acceptée' : 'Marquer refusée')
            ->icon($status === 'accepted' ? 'heroicon-o-hand-thumb-up' : 'heroicon-o-hand-thumb-down')
            ->color($status === 'accepted' ? 'success' : 'danger')
            ->visible(fn (Invoice $record) => $record->isProforma() && in_array($record->status, ['draft', 'sent']) && static::can('update', $record))
            ->requiresConfirmation()
            ->action(fn (Invoice $record) => $record->update(['status' => $status]));
    }

    public static function convert(): Action
    {
        return Action::make('convert')
            ->label('Convertir en facture')
            ->icon('heroicon-o-arrow-path-rounded-square')
            ->color('success')
            ->visible(fn (Invoice $record) => $record->isProforma() && ! in_array($record->status, ['converted', 'rejected', 'cancelled'])
                && auth()->user()?->can('create', Invoice::class))
            ->requiresConfirmation()
            ->modalDescription('Une facture brouillon sera créée avec les mêmes lignes. Vous pourrez la vérifier avant de la valider.')
            ->action(function (Invoice $record, Action $action) {
                $invoice = $record->convertToInvoice();
                Notification::make()->success()->title('Facture '.$invoice->number.' créée')->send();
                $action->redirect(InvoiceResource::getUrl('edit', ['record' => $invoice]));
            });
    }

    public static function duplicate(): Action
    {
        return Action::make('duplicate')
            ->label('Dupliquer')
            ->icon('heroicon-o-document-duplicate')
            ->color('gray')
            ->visible(fn () => auth()->user()?->can('create', Invoice::class))
            ->requiresConfirmation()
            ->action(function (Invoice $record, Action $action) {
                $copy = $record->replicate(['number', 'status', 'payment_status', 'amount_paid', 'dgi_number', 'dgi_file', 'dgi_attached_at', 'issued_at', 'cancelled_at', 'proforma_id', 'user_id']);
                $copy->fill(['status' => 'draft', 'payment_status' => 'unpaid', 'amount_paid' => 0, 'issue_date' => now(),
                    'due_date' => now()->addDays((int) Setting::get($record->isProforma() ? 'proforma_valid_days' : 'invoice_due_days', 15))]);
                $copy->save();
                foreach ($record->items as $item) {
                    $copy->items()->create($item->only(['product_id', 'description', 'unit', 'quantity', 'unit_price', 'sort']));
                }
                $copy->recalculate();
                $action->redirect(InvoiceResource::invoiceUrl($copy));
            });
    }
}
