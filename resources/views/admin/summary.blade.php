<x-layouts.app :title="'Admin Dashboard'">
    <div class="space-y-6" x-data="adminDashboard()" x-init="init()">
        <div class="grid md:grid-cols-3 gap-4">
            <div class="bg-white p-4 rounded shadow">
                <div class="text-sm text-gray-500">Clients</div>
                <div class="text-2xl font-semibold" x-text="summary.users"></div>
            </div>
            <div class="bg-white p-4 rounded shadow">
                <div class="text-sm text-gray-500">Pages</div>
                <div class="text-2xl font-semibold" x-text="summary.pages"></div>
            </div>
            <div class="bg-white p-4 rounded shadow">
                <div class="text-sm text-gray-500">Themes</div>
                <div class="text-2xl font-semibold" x-text="summary.themes"></div>
            </div>
        </div>

        <div class="bg-white p-6 rounded shadow" x-data>
            <h2 class="text-lg font-semibold mb-4">Add Theme</h2>
            <form class="grid md:grid-cols-2 gap-4" @submit.prevent="createTheme()">
                <div class="md:col-span-1">
                    <label class="block text-sm font-medium">Name</label>
                    <input x-model="newTheme.name" required class="mt-1 w-full border rounded p-2" />
                </div>
                <div class="md:col-span-1">
                    <label class="block text-sm font-medium">Key (optional)</label>
                    <input x-model="newTheme.key" class="mt-1 w-full border rounded p-2" placeholder="auto-generated if empty" />
                </div>
                <div>
                    <label class="block text-sm font-medium">Primary Color</label>
                    <input type="color" x-model="newTheme.primary_color" class="mt-1 w-full h-10" />
                </div>
                <div>
                    <label class="block text-sm font-medium">Secondary Color</label>
                    <input type="color" x-model="newTheme.secondary_color" class="mt-1 w-full h-10" />
                </div>
                <div>
                    <label class="block text-sm font-medium">Background Color</label>
                    <input type="color" x-model="newTheme.background_color" class="mt-1 w-full h-10" />
                </div>
                <div>
                    <label class="block text-sm font-medium">Text Color</label>
                    <input type="color" x-model="newTheme.text_color" class="mt-1 w-full h-10" />
                </div>
                <label class="md:col-span-2 inline-flex items-center gap-2 text-sm">
                    <input type="checkbox" x-model="newTheme.is_default" />
                    Set as default theme
                </label>
                <div class="md:col-span-2 flex items-center gap-3">
                    <button class="bg-blue-600 text-white px-4 py-2 rounded">Save Theme</button>
                    <span class="text-sm" :class="themeMessageClass" x-text="themeMessage"></span>
                </div>
            </form>
        </div>

        <div class="bg-white p-6 rounded shadow">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-lg font-semibold">Client Pages</h2>
                <button @click="loadPages" class="text-sm text-blue-600">Refresh</button>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="text-left text-gray-500">
                            <th class="py-2 pr-4">Title</th>
                            <th class="py-2 pr-4">Client</th>
                            <th class="py-2 pr-4">Slug</th>
                            <th class="py-2 pr-4">Views</th>
                            <th class="py-2">Published</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-if="pages.length === 0">
                            <tr>
                                <td colspan="5" class="py-4 text-center text-gray-500">No client pages yet.</td>
                            </tr>
                        </template>
                        <template x-for="page in pages" :key="page.id">
                            <tr class="border-t">
                                <td class="py-2 pr-4">
                                    <div class="font-medium" x-text="page.title"></div>
                                    <div class="text-xs text-gray-500" x-text="new Date(page.created_at).toLocaleString()"></div>
                                </td>
                                <td class="py-2 pr-4">
                                    <div x-text="page.client || 'Unknown'"></div>
                                    <div class="text-xs text-gray-500" x-text="page.client_email"></div>
                                </td>
                                <td class="py-2 pr-4" x-text="'/' + page.slug"></td>
                                <td class="py-2 pr-4" x-text="page.total_views"></td>
                                <td class="py-2" x-text="page.is_published ? 'Yes' : 'No'"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white p-6 rounded shadow">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold">Analytics</h2>
                <button @click="exportCsv" class="text-sm text-blue-600">Export CSV</button>
            </div>
            <div class="grid md:grid-cols-2 gap-4 mt-4">
                <div class="md:col-span-2">
                    <h3 class="text-sm text-gray-500 mb-2">Daily (Last 30 days)</h3>
                    <canvas id="adminDailyChart" height="80"></canvas>
                </div>
                <div>
                    <h3 class="text-sm text-gray-500 mb-2">Weekly (Last 12 weeks)</h3>
                    <canvas id="adminWeeklyChart" height="120"></canvas>
                </div>
                <div>
                    <h3 class="text-sm text-gray-500 mb-2">Monthly (Last 12 months)</h3>
                    <canvas id="adminMonthlyChart" height="120"></canvas>
                </div>
            </div>
        </div>
    </div>

    <script>
        function adminDashboard(){
            return {
                summary: { users: '-', pages: '-', themes: '-' },
                newTheme: {
                    name: '',
                    key: '',
                    primary_color: '#111827',
                    secondary_color: '#1D4ED8',
                    background_color: '#FFFFFF',
                    text_color: '#111827',
                    is_default: false,
                },
                themeMessage: '',
                themeMessageClass: '',
                pages: [],
                charts: {},
                async init(){
                    const allowed = await this.ensureAdmin();
                    if (!allowed) return;
                    await Promise.all([
                        this.loadSummary(),
                        this.loadPages(),
                        this.loadStats(),
                    ]);
                },
                async ensureAdmin(){
                    const me = await fetch('/api/me', { headers: api.headers() });
                    if (me.status === 401) { location.href='/login'; return false; }
                    if (!me.ok) { return false; }
                    const user = await me.json();
                    if (user.role !== 'admin') { location.href='/app/dashboard'; return false; }
                    return true;
                },
                async loadSummary(){
                    const res = await fetch('/api/admin/summary', { headers: api.headers() });
                    if (!res.ok) return;
                    this.summary = await res.json();
                },
                async createTheme(){
                    this.themeMessage = '';
                    this.themeMessageClass = '';
                    const payload = { ...this.newTheme };
                    const res = await fetch('/api/admin/themes', {
                        method: 'POST',
                        headers: { ...api.headers(), 'Content-Type': 'application/json' },
                        body: JSON.stringify(payload),
                    });
                    if (res.ok) {
                        this.themeMessage = 'Theme created successfully';
                        this.themeMessageClass = 'text-green-600';
                        this.newTheme = {
                            name: '', key: '',
                            primary_color: '#111827',
                            secondary_color: '#1D4ED8',
                            background_color: '#FFFFFF',
                            text_color: '#111827',
                            is_default: false,
                        };
                        this.loadSummary();
                    } else {
                        const data = await res.json().catch(() => ({}));
                        const message = data.message || (data.errors ? Object.values(data.errors).flat().join(' ') : 'Failed to create theme');
                        this.themeMessage = message;
                        this.themeMessageClass = 'text-red-600';
                    }
                },
                async loadPages(){
                    const res = await fetch('/api/admin/pages', { headers: api.headers() });
                    if (!res.ok) return;
                    this.pages = await res.json();
                },
                async loadStats(){
                    const res = await fetch('/api/admin/stats', { headers: api.headers() });
                    if (!res.ok) return;
                    const s = await res.json();
                    this.renderChart('adminDailyChart', s.daily.map(d => d.day), s.daily.map(d => d.views));
                    this.renderChart('adminWeeklyChart', s.weekly.map(d => d.week), s.weekly.map(d => d.views));
                    this.renderChart('adminMonthlyChart', s.monthly.map(d => d.month), s.monthly.map(d => d.views));
                },
                renderChart(id, labels, data){
                    const ctx = document.getElementById(id);
                    if (!ctx) return;
                    if (this.charts[id]) {
                        const chart = this.charts[id];
                        chart.data.labels = labels;
                        chart.data.datasets[0].data = data;
                        chart.update();
                        return;
                    }
                    this.charts[id] = new Chart(ctx, {
                        type: 'line',
                        data: {
                            labels,
                            datasets: [{
                                label: 'Views',
                                data,
                                fill: false,
                                borderColor: '#0284c7',
                                tension: 0.2,
                            }],
                        },
                        options: { scales: { y: { beginAtZero: true } } },
                    });
                },
                async exportCsv(){
                    const res = await fetch('/api/admin/export', { headers: api.headers() });
                    if (!res.ok) return;
                    const blob = await res.blob();
                    const url = URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = 'admin-analytics.csv';
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    URL.revokeObjectURL(url);
                }
            }
        }
    </script>
</x-layouts.app>


