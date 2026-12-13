{{-- Footer standar. Dipakai layouts.app dan halaman mandiri (beranda). --}}
<footer class="site-footer" role="contentinfo">
    <div class="footer-container">
        <div class="footer-bottom">
            <p>&copy; {{ date('Y') }} PijatNetra. Hak Cipta Dilindungi Undang-Undang. Platform Terapi Pijat Inklusif Tunanetra.</p>
            <ul class="footer-links">
                <li><a href="{{ route('home') }}">Beranda</a></li>
                <li><a href="{{ route('home') }}#aksesibilitas">Aksesibilitas</a></li>
            </ul>
        </div>
    </div>
</footer>
