@php
    $statePath = $getStatePath();
@endphp
<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        x-data="{
            state: $wire.$entangle(@js($statePath)),
            open: false,
            stream: null,
            facing: 'environment',
            devices: 0,
            error: null,
            busy: false,
            max: {{ $getMaxDimension() }},
            supported: !! (navigator.mediaDevices && navigator.mediaDevices.getUserMedia),
            async start() {
                this.error = null;
                if (! this.supported) { this.$refs.native.click(); return; }
                this.open = true;
                this.busy = true;
                try {
                    this.stop(false);
                    this.stream = await navigator.mediaDevices.getUserMedia({
                        video: { facingMode: { ideal: this.facing }, width: { ideal: 1920 }, height: { ideal: 1080 } },
                        audio: false,
                    });
                    this.$refs.video.srcObject = this.stream;
                    await this.$refs.video.play();
                    const all = await navigator.mediaDevices.enumerateDevices();
                    this.devices = all.filter(d => d.kind === 'videoinput').length;
                } catch (e) {
                    this.error = e && e.name === 'NotAllowedError'
                        ? 'Accès à la caméra refusé. Autorisez la caméra dans le navigateur, ou utilisez « Choisir un fichier ».'
                        : 'Caméra indisponible sur cet appareil. Utilisez « Choisir un fichier ».';
                    this.open = false;
                } finally {
                    this.busy = false;
                }
            },
            switchCamera() {
                this.facing = this.facing === 'environment' ? 'user' : 'environment';
                this.start();
            },
            stop(close = true) {
                if (this.stream) { this.stream.getTracks().forEach(t => t.stop()); this.stream = null; }
                if (close) { this.open = false; }
            },
            toJpeg(source, w, h) {
                const ratio = Math.min(1, this.max / Math.max(w, h));
                const canvas = document.createElement('canvas');
                canvas.width = Math.round(w * ratio);
                canvas.height = Math.round(h * ratio);
                canvas.getContext('2d').drawImage(source, 0, 0, canvas.width, canvas.height);
                return canvas.toDataURL('image/jpeg', 0.85);
            },
            capture() {
                const v = this.$refs.video;
                if (! v.videoWidth) { return; }
                this.state = this.toJpeg(v, v.videoWidth, v.videoHeight);
                this.stop();
            },
            destroy() { this.stop(); },
            fromNative(event) {
                const file = event.target.files[0];
                if (! file) { return; }
                const img = new Image();
                img.onload = () => { this.state = this.toJpeg(img, img.naturalWidth, img.naturalHeight); URL.revokeObjectURL(img.src); };
                img.src = URL.createObjectURL(file);
                event.target.value = '';
            },
        }"
        {{ $getExtraAttributeBag()->class(['mb-camera']) }}
    >
        {{-- Repli : appareil photo natif du téléphone quand getUserMedia n'est pas disponible --}}
        <input type="file" accept="image/*" capture="environment" x-ref="native" x-on:change="fromNative($event)" style="display:none">

        <template x-if="! open && ! state">
            <x-filament::button type="button" icon="heroicon-o-camera" color="gray" x-on:click="start()">
                {{ $getButtonLabel() }}
            </x-filament::button>
        </template>

        <div x-show="open" x-cloak style="position:relative;border-radius:12px;overflow:hidden;background:#000;max-width:520px">
            <video x-ref="video" playsinline muted style="width:100%;display:block;max-height:60vh;object-fit:contain"></video>
            <div x-show="busy" style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;color:#fff;font-size:.9rem">Ouverture de la caméra…</div>
            <div style="position:absolute;left:0;right:0;bottom:0;display:flex;gap:.5rem;justify-content:center;align-items:center;padding:.75rem;background:linear-gradient(transparent,rgba(0,0,0,.6))">
                <x-filament::button type="button" color="gray" size="sm" x-on:click="stop()">Annuler</x-filament::button>
                <x-filament::button type="button" icon="heroicon-o-camera" x-on:click="capture()">Capturer</x-filament::button>
                <x-filament::icon-button type="button" icon="heroicon-o-arrow-path" color="gray" label="Changer de caméra" x-show="devices > 1" x-on:click="switchCamera()" />
            </div>
        </div>

        <div x-show="state && ! open" x-cloak style="display:flex;flex-wrap:wrap;gap:.75rem;align-items:flex-start">
            <img x-bind:src="state" alt="Photo prise" style="max-width:220px;max-height:220px;border-radius:10px;border:1px solid rgba(128,128,128,.3);object-fit:cover">
            <div style="display:flex;flex-direction:column;gap:.5rem">
                <span style="font-size:.85rem;opacity:.75">Photo prête — elle sera enregistrée avec le formulaire.</span>
                <div style="display:flex;gap:.5rem;flex-wrap:wrap">
                    <x-filament::button type="button" size="sm" color="gray" icon="heroicon-o-arrow-path" x-on:click="state = null; start()">Reprendre</x-filament::button>
                    <x-filament::button type="button" size="sm" color="danger" icon="heroicon-o-trash" x-on:click="state = null">Supprimer</x-filament::button>
                </div>
            </div>
        </div>

        <p x-show="error" x-text="error" x-cloak style="margin-top:.5rem;font-size:.85rem;color:rgb(220 38 38)"></p>
    </div>
</x-dynamic-component>
