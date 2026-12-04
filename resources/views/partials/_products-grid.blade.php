@php
    $showcase = [
        ['baguette.jpg', 'Baguettes de soudure', 'Soudure & métallerie'],
        ['product-2.jpg', 'Pièces de pompes & accouplements', 'Pompage & hydraulique'],
        ['product-3.jpg', 'Pompes submersibles', 'Pompage & hydraulique'],
        ['product-4.jpg', 'Disjoncteurs & appareillage', 'Électricité industrielle'],
        ['product-5.jpg', 'Roulements & pièces mécaniques', 'Mécanique'],
        ['product-6.jpg', 'Bottes & sécurité incendie', 'Équipements de protection'],
        ['product-7.jpg', 'Réfléchissants & tenues de travail', 'Équipements de protection'],
        ['product-8.jpg', 'Quincaillerie générale', 'Produits d’entretien & outillage'],
    ];
    $limit = $limit ?? count($showcase);
@endphp
<div class="row">
    @foreach(array_slice($showcase, 0, $limit) as $i => [$img, $title, $tag])
        <div class="col-lg-3 col-md-6 col-6">
            <div class="mb-product-card wow fadeInUp" data-wow-delay="{{ ($i % 4) * 0.15 }}s">
                <figure class="image-anime">
                    <img src="{{ asset('images/'.$img) }}" alt="{{ $title }}" loading="lazy" width="600" height="600">
                </figure>
                <div class="mb-product-body">
                    <span class="mb-product-tag">{{ $tag }}</span>
                    <h3>{{ $title }}</h3>
                </div>
            </div>
        </div>
    @endforeach
</div>
