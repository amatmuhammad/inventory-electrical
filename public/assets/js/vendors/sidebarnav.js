/* Sidebar mini navigation
   - Menyimpan preferensi lebar sidebar di localStorage ("sidebarExpanded").
   - Kelas `expanded` / `collapsed` dipasang pada <html> agar CSS bisa mengatur
     lebar sidebar, margin konten, dan ikon tombol toggle.
*/
(function () {
    'use strict';

    var STORAGE_KEY = 'sidebarExpanded';
    var DESKTOP_QUERY = '(min-width: 991px)';
    var root = document.documentElement;

    function isExpanded() {
        return !root.classList.contains('collapsed');
    }

    function syncToggleState() {
        var expanded = isExpanded();

        document.querySelectorAll('.sidebar-toggle').forEach(function (toggle) {
            toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            toggle.setAttribute('aria-label', expanded ? 'Ciutkan sidebar' : 'Lebarkan sidebar');
        });
    }

    function applyState(expanded) {
        root.classList.toggle('expanded', expanded);
        root.classList.toggle('collapsed', !expanded);
        localStorage.setItem(STORAGE_KEY, expanded ? 'true' : 'false');
        syncToggleState();
    }

    function initState() {
        var stored = localStorage.getItem(STORAGE_KEY);
        var expanded = stored === null ? !root.classList.contains('collapsed') : stored !== 'false';

        root.classList.toggle('expanded', expanded);
        root.classList.toggle('collapsed', !expanded);
        syncToggleState();
    }

    function syncSidebarHeight() {
        var sidebar = document.getElementById('miniSidebar');
        if (!sidebar) {
            return;
        }

        if (window.matchMedia(DESKTOP_QUERY).matches) {
            sidebar.style.height = window.innerHeight + 'px';
        } else {
            sidebar.style.removeProperty('height');
        }
    }

    function markActiveLink() {
        var currentHref = window.location.href;
        var currentPath = window.location.pathname.replace(/^\//, '');

        document.querySelectorAll('#miniSidebar .nav-link, #miniSidebar .dropdown-item').forEach(function (link) {
            var href = link.getAttribute('href');
            if (!href || href === '#' || href.charAt(0) === '#') {
                return;
            }

            var target = link.href.replace(/^\//, '');
            var matches = target === currentPath || link.href === currentHref;

            if (!matches) {
                return;
            }

            link.classList.add('active');
            var parentDropdown = link.closest('.dropdown');
            if (parentDropdown) {
                var trigger = parentDropdown.querySelector('.dropdown-toggle');
                if (trigger) {
                    trigger.classList.add('active');
                    trigger.setAttribute('aria-expanded', 'true');
                    var menu = trigger.nextElementSibling;
                    if (menu) {
                        menu.classList.add('show');
                    }
                }
            }
        });
    }

    initState();

    document.addEventListener('DOMContentLoaded', function () {
        initState();

        document.querySelectorAll('.sidebar-toggle').forEach(function (toggle) {
            toggle.addEventListener('click', function () {
                applyState(!isExpanded());
                syncSidebarHeight();
            });
        });

        markActiveLink();
        syncSidebarHeight();
    });

    window.addEventListener('resize', syncSidebarHeight);
})();
