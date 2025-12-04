{{-- resources/views/noticias/show.blade.php --}}
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{{ $noticia->titulo }} - Silfer Academia</title>

  <link rel="preconnect" href="https://fonts.googleapis.com" crossorigin>
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js" defer></script>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/css/web/lectura.css">

  {{-- Scrollbar sutil para el panel lateral --}}
  <style>
    .nice-scroll::-webkit-scrollbar { width: 10px; }
    .nice-scroll::-webkit-scrollbar-track { background: #eef2f7; border-radius: 8px; }
    .nice-scroll::-webkit-scrollbar-thumb { background: #cfd8e3; border-radius: 8px; }
    .nice-scroll::-webkit-scrollbar-thumb:hover { background: #b8c4d6; }
    .nice-scroll { scrollbar-width: thin; scrollbar-color: #cfd8e3 #eef2f7; }
    /* Fallback line-clamp-2 si el CDN no trae el plugin */
    .line-clamp-2 { display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; }
  </style>
</head>

<body class="bg-[#DDE3E8] font-body">
  {{-- Barra lateral --}}
  <div class="fixed top-0 left-0 h-full w-20 bg-[#00264B] text-white z-50 hidden md:flex flex-col items-center py-8">
    <div class="mb-12">
      <a href="{{ url('/') }}">
        <div class="bg-[#1A4FD3] text-white p-2 rounded-full">
          <i data-lucide="graduation-cap" class="w-6 h-6" aria-hidden="true"></i>
        </div>
      </a>
    </div>
  </div>

  @include('header')

  @php
    use Illuminate\Support\Str;
    use Illuminate\Support\Facades\Storage;

    // Imagen principal (URL absoluta)
    $imgPath = $noticia->imagen ?: 'images/no-photo.jpg';
    $img = Str::startsWith($imgPath, ['http://','https://'])
      ? $imgPath
      : asset(ltrim($imgPath, '/'));

    // Aspect ratio e info para reservar espacio (mejor CLS)
    $aspect = '16 / 9';
    $imgWidth = 1600; $imgHeight = 900; // fallback
    try {
      $path = parse_url($img, PHP_URL_PATH);
      $local = public_path($path ?? '');
      if ($path && file_exists($local)) {
        [$iw, $ih] = @getimagesize($local) ?: [0,0];
        if ($iw && $ih) {
          $aspect = $iw.' / '.$ih;
          $imgWidth = $iw; $imgHeight = $ih;
        }
      }
    } catch (\Throwable $e) { /* ignore */ }

    $fecha = $noticia->fecha?->locale('es')->translatedFormat('j \\d\\e F, Y');
    $lead  = Str::limit(strip_tags($noticia->descripcion ?? ''), 260);

    // Documento PDF
    $docRaw = $noticia->documento ?? null;
    $docUrl = null; $docExists = false;

    if ($docRaw) {
      if (Str::startsWith($docRaw, ['http://','https://'])) {
        $docUrl = $docRaw; $docExists = true;
      } elseif (Str::startsWith($docRaw, 'storage/')) {
        $docUrl = asset($docRaw); $docExists = file_exists(public_path($docRaw));
      } elseif (Str::startsWith($docRaw, 'public/')) {
        $docUrl = asset(Storage::url($docRaw)); $docExists = Storage::exists($docRaw);
      } else {
        $docUrl = asset(ltrim($docRaw, '/'));
        $docPath = parse_url($docUrl, PHP_URL_PATH);
        $docExists = $docPath ? file_exists(public_path($docPath)) : false;
      }
    }

    // Flag final para renderizar el bloque Documento
    $hasDoc = $docUrl && $docExists;

    // Para JSON-LD
    $published = optional($noticia->fecha)->toDateString();
  @endphp

  {{-- JSON-LD mínimo para SEO de la noticia --}}
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@type": "NewsArticle",
    "headline": {!! json_encode($noticia->titulo) !!},
    "image": {!! json_encode([$img]) !!},
    "datePublished": "{{ $published }}",
    "dateModified": "{{ $published }}",
    "publisher": {
      "@type": "Organization",
      "name": "Silfer Academia",
      "logo": { "@type": "ImageObject", "url": "{{ asset('images/logo.png') }}" }
    }
  }
  </script>

  <main class="md:pl-20 pl-0 pt-20 min-h-screen">
    <div class="max-w-7xl mx-auto px-6 py-8">

      <nav class="mb-8">
        <a href="{{ route('noticias.index') }}"
           class="inline-flex items-center space-x-2 text-[#1A4FD3] hover:text-[#4A84F7] transition-all duration-200 hover:translate-x-1"
           aria-label="Volver al listado de noticias">
          <i data-lucide="arrow-left" class="w-4 h-4" aria-hidden="true"></i>
          <span class="font-medium">Volver a noticias</span>
        </a>
      </nav>

      <div class="grid lg:grid-cols-3 gap-12">
        <article class="lg:col-span-2">
          <div class="mb-8">
            <h1 class="text-5xl font-display font-bold text-gray-900 mb-6 leading-tight">
              {{ $noticia->titulo }}
            </h1>

            @if ($lead)
              <p class="text-xl text-gray-600 leading-relaxed mb-8 font-medium text-justify">
                {{ $lead }}
              </p>
            @endif

            <div class="flex items-center justify-between pb-8 border-b border-[#DDE3E8]">
              <div class="flex items-center space-x-6">
                <div class="flex items-center space-x-4 text-sm text-gray-600">
                  @if ($fecha)
                    <div class="flex items-center space-x-1">
                      <i data-lucide="calendar" class="w-4 h-4" aria-hidden="true"></i>
                      <span>{{ $fecha }}</span>
                    </div>
                  @endif
                </div>
              </div>
            </div>
          </div>

          {{-- IMAGEN PRINCIPAL — sin recorte, ocupando el ancho por proporción --}}
          <div class="mb-10">
            <div class="w-full rounded-2xl overflow-hidden shadow-2xl bg-white" style="aspect-ratio: {{ $aspect }};">
              <img
                src="{{ $img }}"
                alt="{{ $noticia->titulo }}"
                class="w-full h-full object-contain object-center"
                decoding="async"
                fetchpriority="high"
                loading="eager"
                width="{{ $imgWidth }}" height="{{ $imgHeight }}"
                srcset="{{ $img }} 1600w, {{ $img }} 1200w, {{ $img }} 800w"
                sizes="(min-width: 1024px) 880px, 100vw"
              />
            </div>
          </div>

          {{-- Documento (PDF) - Se muestra solo si existe --}}
          @if ($hasDoc)
            <div class="mt-16 bg-white rounded-2xl shadow-lg overflow-hidden">
              <div class="bg-gradient-to-r from-[#1A4FD3] to-[#4A84F7] text-white p-6">
                <h3 class="text-xl font-bold flex items-center">
                  <i data-lucide="file-text" class="w-6 h-6 mr-3" aria-hidden="true"></i>
                  Documento
                </h3>
              </div>

              <div class="p-6">
                <div class="mb-6">
                  <div class="bg-gray-50 rounded-lg p-4 border-2 border-dashed border-gray-300">
                    <object
                      data="{{ $docUrl }}#view=FitH&pagemode=thumbs"
                      type="application/pdf"
                      title="Documento adjunto: {{ $noticia->titulo }}"
                      class="w-full h-96 rounded-lg border border-gray-200">
                      <p class="p-4 text-sm text-gray-600">
                        Tu navegador no puede mostrar el PDF.
                        <a href="{{ $docUrl }}" target="_blank" rel="noopener noreferrer" class="text-[#1A4FD3] underline">
                          Ábrelo en una pestaña nueva
                        </a>.
                      </p>
                    </object>
                  </div>
                </div>

                <div class="flex flex-wrap items-center justify-center gap-3">
                  <a href="{{ $docUrl }}" target="_blank" rel="noopener noreferrer"
                     class="inline-flex items-center px-6 py-3 bg-white border border-gray-300 text-gray-700 font-semibold rounded-xl hover:bg-gray-50 transition-all">
                    <i data-lucide="eye" class="w-5 h-5 mr-2" aria-hidden="true"></i>
                    Ver en pestaña nueva
                  </a>
                  <a href="{{ $docUrl }}" download
                     class="inline-flex items-center px-8 py-4 bg-gradient-to-r from-[#1A4FD3] to-[#4A84F7] text-white font-semibold rounded-xl hover:from-[#0F1F3D] hover:to-[#1A4FD3] transition-all duration-300 transform hover:scale-105 shadow-lg hover:shadow-xl">
                    <i data-lucide="download" class="w-5 h-5 mr-3" aria-hidden="true"></i>
                    Descargar PDF
                  </a>
                </div>
              </div>
            </div>
          @endif
        </article>

        {{-- ========= OTRAS NOTICIAS ========= --}}
        <aside class="lg:col-span-1">
          <div class="sticky top-32">
            <div class="bg-gradient-to-r from-[#1A4FD3] to-[#4A84F7] text-white p-4 rounded-t-2xl">
              <h3 class="text-lg font-bold flex items-center">
                <i data-lucide="newspaper" class="w-5 h-5 mr-2" aria-hidden="true"></i>
                Otras Noticias
              </h3>
            </div>

            <div class="bg-white rounded-b-2xl shadow-lg p-4 space-y-6 overflow-y-auto nice-scroll max-h-[540px]">
              @forelse($others as $item)
                @php
                  $oImgPath = $item->imagen ?: 'images/no-photo.jpg';
                  $oImg = Str::startsWith($oImgPath, ['http://','https://'])
                    ? $oImgPath
                    : asset(ltrim($oImgPath, '/'));
                  $oDate = $item->fecha?->locale('es')->translatedFormat('j \\d\\e F, Y');
                @endphp
                <a href="{{ route('noticias.show', $item) }}" class="group block">
                  <div class="bg-white rounded-lg p-4 shadow-sm border border-[#DDE3E8] hover:shadow-md transition-shadow">
                    <div class="w-full aspect-[16/9] rounded-lg overflow-hidden mb-3">
                      <img src="{{ $oImg }}" alt="{{ $item->titulo }}"
                           class="w-full h-full object-cover"
                           loading="lazy" decoding="async" />
                    </div>
                    <h4 class="font-semibold text-gray-900 mb-2 group-hover:text-[#1A4FD3] transition-colors">
                      {{ $item->titulo }}
                    </h4>
                    <p class="text-gray-600 text-sm mb-3 line-clamp-2 text-justify">
                      {{ \Illuminate\Support\Str::limit(strip_tags($item->descripcion ?? ''), 120) }}
                    </p>
                    <div class="flex items-center justify-between text-xs text-gray-500">
                      <span>{{ $oDate }}</span>
                    </div>
                  </div>
                </a>
              @empty
                <div class="text-gray-500 text-sm">No hay más noticias.</div>
              @endforelse
            </div>
          </div>
        </aside>
        {{-- ======== /OTRAS NOTICIAS ========= --}}
      </div>
    </div>
  </main>

  @include('footer')

  <script>
    window.addEventListener('DOMContentLoaded', () => {
      if (window.lucide) window.lucide.createIcons();
    });
  </script>
  <script src="/js/web/main.js" defer></script>
</body>

</html>
