<?php

namespace App\Filament\Forms;

use Filament\Forms\Components\Field;

/**
 * Prise de photo directe (caméra du téléphone / webcam) dans un formulaire.
 * L'état est une image JPEG en data-URL ; elle est enregistrée sur disque par
 * App\Support\CapturedImage au moment de la sauvegarde.
 */
class CameraCapture extends Field
{
    protected string $view = 'filament.forms.camera-capture';

    protected int $maxDimension = 1600;

    protected string $buttonLabel = 'Prendre une photo';

    protected function setUp(): void
    {
        parent::setUp();

        $this->dehydrated(true)->default(null);
    }

    public function maxDimension(int $pixels): static
    {
        $this->maxDimension = $pixels;

        return $this;
    }

    public function getMaxDimension(): int
    {
        return $this->maxDimension;
    }

    public function buttonLabel(string $label): static
    {
        $this->buttonLabel = $label;

        return $this;
    }

    public function getButtonLabel(): string
    {
        return $this->buttonLabel;
    }
}
