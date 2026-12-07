{{-- Tournesol 3D et abeille réaliste : SVG (dégradés, ombres) + animation SMIL ; fond transparent, aucune image à télécharger. --}}
@php
    $cx = 250; $cy = 235;
    // Pétales : deux couronnes décalées (celle de derrière est plus sombre et plus grande) ; légère variation pour un rendu naturel.
    $petales = collect(range(0, 23))->map(fn ($i) => [
        'angle' => $i * 15 + sin($i * 2.1) * 2.5,
        'echelle' => 1 + sin($i * 2.3) * 0.05,
    ]);
    // Graines : spirale de Fibonacci (angle d'or), comme sur un vrai tournesol.
    $graines = collect(range(1, 300))->map(function ($n) use ($cx, $cy) {
        $r = 4.45 * sqrt($n);
        $a = deg2rad($n * 137.508);

        return ['x' => round($cx + $r * cos($a), 1), 'y' => round($cy + $r * sin($a), 1), 'r' => round(1.5 + $r * 0.032, 2),
            'c' => $n % 7 === 0 ? '#D4A03C' : ($r > 56 ? '#7A4C21' : ($r > 30 ? '#5E3817' : '#44270F'))];
    });
@endphp
<div class="fleur-3d fleur-3d--auto mx-auto w-full max-w-[460px]" id="fleur-3d" aria-hidden="true">
    <div class="fleur-3d__inclinaison">
        <svg id="tournesol" viewBox="0 0 500 540" role="img" aria-label="Une abeille vole depuis sa ruche jusqu'à un tournesol" class="h-auto w-full overflow-visible">
            <defs>
                <linearGradient id="petale-av" x1="0" y1="1" x2="0" y2="0"><stop offset="0" stop-color="#E07B00"/><stop offset=".45" stop-color="#F9A800"/><stop offset="1" stop-color="#FFD84A"/></linearGradient>
                <linearGradient id="petale-ar" x1="0" y1="1" x2="0" y2="0"><stop offset="0" stop-color="#B85F00"/><stop offset=".5" stop-color="#E08C00"/><stop offset="1" stop-color="#F2B935"/></linearGradient>
                <radialGradient id="disque" cx=".4" cy=".35" r=".75"><stop offset="0" stop-color="#8E5A2A"/><stop offset=".55" stop-color="#4E2D12"/><stop offset="1" stop-color="#2A1608"/></radialGradient>
                <radialGradient id="ombre" cx=".5" cy=".5" r=".5"><stop offset="0" stop-color="#000" stop-opacity=".35"/><stop offset="1" stop-color="#000" stop-opacity="0"/></radialGradient>
                <linearGradient id="tige" x1="0" x2="1"><stop offset="0" stop-color="#1F6B2B"/><stop offset=".5" stop-color="#3FA24A"/><stop offset="1" stop-color="#1C5C27"/></linearGradient>
                <linearGradient id="feuille" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#58B955"/><stop offset="1" stop-color="#1F6B2B"/></linearGradient>
                <radialGradient id="thorax" cx=".35" cy=".3" r=".8"><stop offset="0" stop-color="#E2B04A"/><stop offset=".6" stop-color="#7A5420"/><stop offset="1" stop-color="#3A2610"/></radialGradient>
                <linearGradient id="ventre" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fff" stop-opacity=".45"/><stop offset=".45" stop-color="#fff" stop-opacity="0"/><stop offset="1" stop-color="#000" stop-opacity=".45"/></linearGradient>
                <linearGradient id="aile" x1="0" y1="1" x2="1" y2="0"><stop offset="0" stop-color="#fff" stop-opacity=".85"/><stop offset="1" stop-color="#BFD8F2" stop-opacity=".35"/></linearGradient>
                <radialGradient id="oeil" cx=".35" cy=".3" r=".8"><stop offset="0" stop-color="#6B5A4A"/><stop offset="1" stop-color="#0E0803"/></radialGradient>
                <linearGradient id="bois" x1="0" x2="1"><stop offset="0" stop-color="#E9A41F"/><stop offset="1" stop-color="#B9770F"/></linearGradient>
                <clipPath id="abdomen-clip"><ellipse cx="-19" cy="0" rx="19" ry="12.5"/></clipPath>
                <path id="petale" d="M0 -70C18 -98 21 -150 2 -180C-19 -150 -17 -98 0 -70Z"/>
            </defs>

            {{-- ombre au sol --}}
            <ellipse cx="250" cy="525" rx="150" ry="12" fill="url(#ombre)"/>

            {{-- tige et feuilles --}}
            <g>
                <path d="M244 410C240 460 250 500 246 530L262 530C264 500 258 460 258 410Z" fill="url(#tige)"/>
                <path d="M248 478C205 478 170 455 160 418C205 420 240 442 248 478Z" fill="url(#feuille)"/><path d="M248 478C218 466 190 448 170 424" stroke="#1C5C27" stroke-width="1.5" fill="none" opacity=".6"/>
                <path d="M256 462C300 462 338 440 346 404C300 406 264 428 256 462Z" fill="url(#feuille)"/><path d="M256 462C286 450 316 432 336 410" stroke="#1C5C27" stroke-width="1.5" fill="none" opacity=".6"/>
            </g>

            {{-- fleur --}}
            <g class="respire">
                <g transform="translate({{ $cx }} {{ $cy }}) scale(1.1)" data-prof="3">
                    @foreach ($petales as $i => $p)
                        <use href="#petale" fill="url(#petale-ar)" stroke="#A85A00" stroke-width="1.2" transform="rotate({{ $p['angle'] + 7.5 }}) scale({{ round($p['echelle'] * 1.0, 3) }})"/>
                    @endforeach
                </g>
                <g transform="translate({{ $cx }} {{ $cy }})" data-prof="6">
                    @foreach ($petales as $i => $p)
                        <g transform="rotate({{ $p['angle'] }}) scale({{ round($p['echelle'], 3) }})">
                            <use href="#petale" fill="url(#petale-av)" stroke="#C26A00" stroke-width="1.2"/>
                            <path d="M0 -78L1 -165" stroke="#C26A00" stroke-width="1.4" opacity=".45" fill="none"/>
                            <path d="M0 -70C18 -98 21 -150 2 -180L0 -70Z" fill="#fff" opacity=".13"/>
                        </g>
                    @endforeach
                </g>
                {{-- disque central --}}
                <g data-prof="10">
                    <circle cx="{{ $cx }}" cy="{{ $cy }}" r="82" fill="url(#disque)" stroke="#2A1608" stroke-width="3"/>
                    @foreach ($graines as $g)
                        <circle cx="{{ $g['x'] }}" cy="{{ $g['y'] }}" r="{{ $g['r'] }}" fill="{{ $g['c'] }}"/>
                    @endforeach
                    <circle cx="{{ $cx }}" cy="{{ $cy }}" r="76" fill="none" stroke="#9C8A38" stroke-width="4" stroke-dasharray="2.5 5" opacity=".7"/>
                    <ellipse cx="{{ $cx - 22 }}" cy="{{ $cy - 30 }}" rx="38" ry="22" transform="rotate(-28 {{ $cx - 22 }} {{ $cy - 30 }})" fill="#fff" opacity=".1"/>
                </g>
            </g>

            {{-- ruche (point de départ) --}}
            <g stroke="#3B2412" stroke-width="2" stroke-linejoin="round">
                <path d="M6 452L50 424l44 28z" fill="url(#bois)"/>
                <rect x="14" y="452" width="72" height="20" fill="#FFC94D"/>
                <rect x="14" y="472" width="72" height="20" fill="#FFF1C9"/>
                <rect x="14" y="492" width="72" height="14" fill="#FFC94D"/>
                <rect x="38" y="494" width="24" height="8" rx="3" fill="#2B170A"/>
                <path d="M86 452l10-6v54l-10 6z" fill="#B9770F" stroke-width="1.5"/>
            </g>

            {{-- trajet --}}
            <path id="trajet" d="M52 498C0 440 70 360 130 392C190 424 140 470 100 430C60 390 170 296 232 300C292 304 322 262 300 224C292 210 262 214 250 232C238 250 268 262 292 242C330 210 380 130 480 50" fill="none" stroke="#FFF1B8" stroke-opacity=".4" stroke-width="2" stroke-dasharray="3 9" stroke-linecap="round"/>

            {{-- abeille --}}
            <g id="abeille-vol" opacity="0">
                <animate attributeName="opacity" dur="16s" repeatCount="indefinite" keyTimes="0;.02;.93;1" values="0;1;1;0"/>
                <animateMotion dur="16s" repeatCount="indefinite" rotate="auto" calcMode="linear" keyTimes="0;.36;.74;1" keyPoints="0;.56;.76;1"
                    path="M52 498C0 440 70 360 130 392C190 424 140 470 100 430C60 390 170 296 232 300C292 304 322 262 300 224C292 210 262 214 250 232C238 250 268 262 292 242C330 210 380 130 480 50"/>
                <g transform="scale(2)">
                    <ellipse cx="2" cy="16" rx="26" ry="5" fill="#000" opacity=".16"/>
                    <g class="bob">
                        {{-- pattes --}}
                        <g stroke="#2B170A" stroke-width="1.5" fill="none" stroke-linecap="round">
                            <path d="M8 7l-4 9 -3 4M13 7l1 9 3 5M3 7l-9 8 -6 3"/><path d="M8 -7l-4 -9 -3 -4M13 -7l1 -9 3 -5M3 -7l-9 -8 -6 -3" opacity=".55"/>
                        </g>
                        {{-- ailes --}}
                        <g class="aile"><path d="M4 -6C-6 -26 -20 -34 -34 -30C-34 -14 -20 -2 4 -6Z" fill="url(#aile)" stroke="#6C86A6" stroke-width=".8"/><path d="M2 -7L-26 -27M0 -6L-18 -16" stroke="#6C86A6" stroke-width=".6" opacity=".6"/></g>
                        <g class="aile" style="animation-duration:.082s"><path d="M10 -6C6 -28 -4 -38 -18 -36C-18 -18 -4 -4 10 -6Z" fill="url(#aile)" stroke="#6C86A6" stroke-width=".8" opacity=".85"/></g>
                        {{-- abdomen rayé --}}
                        <g clip-path="url(#abdomen-clip)">
                            <rect x="-40" y="-14" width="40" height="28" fill="#F2A900"/>
                            <rect x="-33" y="-14" width="7" height="28" fill="#1B1208"/><rect x="-21" y="-14" width="7" height="28" fill="#1B1208"/><rect x="-9" y="-14" width="6" height="28" fill="#1B1208"/>
                            <rect x="-40" y="-14" width="40" height="28" fill="url(#ventre)"/>
                        </g>
                        <path d="M-38 0l-5 0" stroke="#1B1208" stroke-width="2.2" stroke-linecap="round"/>
                        {{-- thorax duveteux --}}
                        <circle cx="6" cy="0" r="11.5" fill="url(#thorax)" stroke="#3A2610" stroke-width="3" stroke-dasharray="1 1.6"/>
                        {{-- tête, oeil, antennes --}}
                        <ellipse cx="21" cy="1" rx="8" ry="7.5" fill="#2B170A"/>
                        <ellipse cx="24" cy="-2" rx="3.6" ry="4.8" fill="url(#oeil)"/><circle cx="25" cy="-4" r="1.1" fill="#fff" opacity=".9"/>
                        <path d="M26 -4Q32 -11 37 -12M27 -2Q35 -6 40 -4" stroke="#2B170A" stroke-width="1.2" fill="none" stroke-linecap="round"/>
                        <circle cx="37" cy="-12" r="1.2" fill="#2B170A"/><circle cx="40" cy="-4" r="1.2" fill="#2B170A"/>
                    </g>
                </g>
            </g>
        </svg>
    </div>
</div>
<script>
    (function () {
        const racine = document.getElementById('fleur-3d');
        const svg = document.getElementById('tournesol');
        const reduit = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;

        if (reduit) {
            svg.pauseAnimations && svg.pauseAnimations();
            document.getElementById('abeille-vol').setAttribute('opacity', '1');
            return;
        }

        // Souris : le tournesol se tourne vers le pointeur (3D) ; sur écran tactile, il oscille doucement tout seul.
        if (window.matchMedia && matchMedia('(pointer: fine)').matches) {
            const inclinaison = racine.querySelector('.fleur-3d__inclinaison');
            const profondeurs = svg.querySelectorAll('[data-prof]');
            let attente = false;

            window.addEventListener('pointermove', (e) => {
                if (attente) return;
                attente = true;
                requestAnimationFrame(() => {
                    const x = e.clientX / innerWidth - 0.5, y = e.clientY / innerHeight - 0.5;
                    racine.classList.remove('fleur-3d--auto');
                    inclinaison.style.setProperty('--ry', (x * 22).toFixed(1) + 'deg');
                    inclinaison.style.setProperty('--rx', (-y * 14).toFixed(1) + 'deg');
                    // Parallaxe : le centre se décale un peu plus que les pétales (profondeur).
                    profondeurs.forEach((g) => g.style.translate = (x * g.dataset.prof * -1.2).toFixed(1) + 'px ' + (y * g.dataset.prof * -1.2).toFixed(1) + 'px');
                    attente = false;
                });
            }, { passive: true });
        }
    })();
</script>
