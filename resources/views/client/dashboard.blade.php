<x-layouts.app :title="'Dashboard'">
    <div class="grid md:grid-cols-3 gap-6">
        <div class="md:col-span-3 bg-white p-4 rounded shadow">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold">Overview</h2>
                <a href="/api/client/dashboard/export" target="_blank" class="text-blue-600 text-sm">Export CSV</a>
            </div>
            <div class="mt-4 grid md:grid-cols-3 gap-4 text-sm">
                <div><div class="text-gray-500">Total Views</div><div id="totalViews" class="text-2xl font-semibold">-</div></div>
                <div><div class="text-gray-500">Unique Visitors</div><div id="uniqueVisitors" class="text-2xl font-semibold">-</div></div>
                <div><div class="text-gray-500">Returning Visitors</div><div id="returningVisitors" class="text-2xl font-semibold">-</div></div>
            </div>
        </div>
        <div class="bg-white p-4 rounded shadow md:col-span-3">
            <h3 class="font-medium mb-2">Daily Views (30d)</h3>
            <canvas id="dailyChart" height="80"></canvas>
        </div>
        <div class="bg-white p-4 rounded shadow">
            <h3 class="font-medium mb-2">Weekly (12w)</h3>
            <canvas id="weeklyChart" height="200"></canvas>
        </div>
        <div class="bg-white p-4 rounded shadow">
            <h3 class="font-medium mb-2">Monthly (12m)</h3>
            <canvas id="monthlyChart" height="200"></canvas>
        </div>
    </div>
    <script>
        async function fetchStats(){
            const me = await fetch('/api/me', { headers: api.headers() });
            if (me.status === 401) { location.href='/login'; return; }
            if (me.ok) {
                const user = await me.json();
                if (user.role === 'admin') { location.href = '/admin'; return; }
            }
            const res = await fetch('/api/client/dashboard/stats', { headers: api.headers() });
            if (!res.ok) { if (res.status === 401) location.href='/login'; return; }
            const s = await res.json();
            document.getElementById('totalViews').textContent = s.totalViews;
            document.getElementById('uniqueVisitors').textContent = s.uniqueVisitors;
            document.getElementById('returningVisitors').textContent = s.returningVisitors;
            drawChart('dailyChart', s.daily.map(d=>d.day), s.daily.map(d=>d.views));
            drawChart('weeklyChart', s.weekly.map(d=>d.week), s.weekly.map(d=>d.views));
            drawChart('monthlyChart', s.monthly.map(d=>d.month), s.monthly.map(d=>d.views));
        }
        function drawChart(id, labels, data){
            const ctx = document.getElementById(id);
            new Chart(ctx, { type: 'line', data: { labels, datasets: [{ label:'Views', data, fill:false, borderColor:'#2563eb' }] }, options: { scales: { y: { beginAtZero:true } } } });
        }
        fetchStats();
    </script>
</x-layouts.app>


