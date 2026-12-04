@props(['url', 'variant' => 'table'])

<section
    class="async-region"
    data-async-region
    data-async-url="{{ $url }}"
    aria-busy="true"
    aria-live="polite"
>
    <div data-async-skeleton hidden>
        <x-skeleton-screen :variant="$variant" />
    </div>

    <div data-async-content hidden></div>

    <div class="async-region-error" data-async-error role="alert" hidden>
        <i class="bi bi-wifi-off" aria-hidden="true"></i>
        <strong>Konten gagal dimuat</strong>
        <span>Periksa koneksi Anda, lalu coba muat kembali.</span>
        <button class="btn-green" type="button" data-async-retry>
            <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
            Coba lagi
        </button>
    </div>

    <noscript>
        <p class="async-region-noscript">
            Aktifkan JavaScript untuk pemuatan otomatis atau
            <a href="{{ request()->fullUrlWithQuery(['server_render' => 1]) }}">muat halaman secara langsung</a>.
        </p>
    </noscript>

    {{ $slot }}
</section>
