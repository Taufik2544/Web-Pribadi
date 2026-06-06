        </div> <!-- Close Container -->
    </main> <!-- Close Main -->

    <!-- Footer Area -->
    <footer class="mt-auto py-3">
        <div class="container text-center">
            <p class="text-muted small mb-0">&copy; 2026 Luxury Car Rental. All rights reserved. Panel Pelanggan.</p>
        </div>
    </footer>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Leaflet.js JS (untuk Peta Pelacakan) -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    
    <script>
        // Mengatur link active navbar secara otomatis berdasarkan nama file url
        document.addEventListener("DOMContentLoaded", function() {
            const currentUrl = window.location.pathname.split("/").pop();
            const navLinks = document.querySelectorAll(".navbar-luxury .nav-link");
            navLinks.forEach(link => {
                const linkHref = link.getAttribute("href");
                if (linkHref === currentUrl) {
                    link.classList.add("active");
                }
            });
        });
    </script>
</body>
</html>
