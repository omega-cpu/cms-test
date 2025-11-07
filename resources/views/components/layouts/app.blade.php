<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Client Pages' }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
</head>
<body class="bg-gray-50 text-gray-900" x-data="layoutState()" x-init="init()">
    <style>[x-cloak]{display:none !important;}</style>
    <div class="min-h-screen">
        <nav class="bg-white border-b border-gray-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
                <a href="/" class="font-semibold">Client Pages</a>
                <div class="space-x-4 text-sm" x-cloak x-show="user">
                    <template x-if="user.role !== 'admin'">
                        <span>
                            <a href="/app/dashboard" class="hover:underline">Dashboard</a>
                            <a href="/app/pages/manage" class="hover:underline">Pages</a>
                        </span>
                    </template>
                    <template x-if="user.role === 'admin'">
                        <span>
                            <a href="/admin" class="hover:underline">Admin Overview</a>
                            <a href="/admin/clients" class="hover:underline">Clients</a>
                        </span>
                    </template>
                    <button id="logoutBtn" class="text-red-600">Logout</button>
                </div>
            </div>
        </nav>
        <main class="max-w-7xl mx-auto p-6">
            {{ $slot }}
        </main>
    </div>
    <script>
        const api = {
            token() { return localStorage.getItem('token'); },
            setToken(t) { localStorage.setItem('token', t); },
            clearToken() { localStorage.removeItem('token'); },
            headers() {
                const h = { 'Accept': 'application/json' };
                const t = api.token();
                if (t) h['Authorization'] = 'Bearer ' + t;
                return h;
            }
        };
        const logoutBtn = document.getElementById('logoutBtn');
        if (logoutBtn) {
            logoutBtn.addEventListener('click', async () => {
                try { await fetch('/api/logout', { method: 'POST', headers: api.headers() }); } catch {}
                api.clearToken();
                location.href = '/login';
            });
        }

        function layoutState() {
            return {
                user: null,
                async init() {
                    try {
                        const res = await fetch('/api/me', { headers: api.headers() });
                        if (res.status === 401) {
                            location.href = '/login';
                            return;
                        }
                        if (res.ok) {
                            this.user = await res.json();
                        }
                    } catch (e) {
                        console.error('Failed to load user', e);
                    }
                }
            }
        }
    </script>
</body>
</html>


