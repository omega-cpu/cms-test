<x-layouts.app :title="'Admin Clients'">
    <div class="space-y-6" x-data="adminClients()" x-init="init()">
        <div class="bg-white p-6 rounded shadow">
            <div class="flex items-center justify-between mb-4">
                <h1 class="text-xl font-semibold">Clients</h1>
                <button class="text-sm text-blue-600" @click="loadClients">Refresh</button>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="text-left text-gray-500">
                        <tr>
                            <th class="py-2 pr-4">Client</th>
                            <th class="py-2 pr-4">Email</th>
                            <th class="py-2 pr-4">Pages</th>
                            <th class="py-2 pr-4">Published</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-if="clients.length === 0">
                            <tr>
                                <td colspan="4" class="py-4 text-center text-gray-500">No clients yet.</td>
                            </tr>
                        </template>
                        <template x-for="client in clients" :key="client.id">
                            <tr class="border-t cursor-pointer" :class="{ 'bg-blue-50': selectedClient && selectedClient.id === client.id }" @click="selectClient(client)">
                                <td class="py-2 pr-4 font-medium" x-text="client.name"></td>
                                <td class="py-2 pr-4" x-text="client.email"></td>
                                <td class="py-2 pr-4" x-text="client.pages_count"></td>
                                <td class="py-2 pr-4" x-text="client.published_pages"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white p-6 rounded shadow" x-cloak x-show="selectedClient">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-lg font-semibold" x-text="selectedClient ? selectedClient.name + ' Pages' : 'Client Pages'"></h2>
                    <p class="text-sm text-gray-500" x-text="selectedClient ? selectedClient.email : ''"></p>
                </div>
                <button class="text-sm text-blue-600" @click="loadPages">Reload Pages</button>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="text-left text-gray-500">
                        <tr>
                            <th class="py-2 pr-4">Title</th>
                            <th class="py-2 pr-4">Slug</th>
                            <th class="py-2 pr-4">Views</th>
                            <th class="py-2 pr-4">Status</th>
                            <th class="py-2 pr-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-if="pages.length === 0">
                            <tr>
                                <td colspan="5" class="py-4 text-center text-gray-500">No pages yet for this client.</td>
                            </tr>
                        </template>
                        <template x-for="page in pages" :key="page.id">
                            <tr class="border-t">
                                <td class="py-2 pr-4">
                                    <div class="font-medium" x-text="page.title"></div>
                                    <div class="text-xs text-gray-500" x-text="new Date(page.created_at).toLocaleString()"></div>
                                </td>
                                <td class="py-2 pr-4" x-text="'/' + page.slug"></td>
                                <td class="py-2 pr-4" x-text="page.total_views"></td>
                                <td class="py-2 pr-4">
                                    <span class="px-2 py-1 rounded text-xs" :class="page.is_published ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700'" x-text="page.is_published ? 'Published' : 'Draft'"></span>
                                </td>
                                <td class="py-2 pr-4 space-x-3">
                                    <a class="text-sm text-gray-600" :href="'/preview/' + page.preview_token" target="_blank">Preview</a>
                                    <a class="text-sm text-blue-600" :href="'/page/' + page.slug" target="_blank">View</a>
                                    <button class="text-sm text-green-600" @click="togglePublish(page, true)" x-show="!page.is_published">Publish</button>
                                    <button class="text-sm text-red-600" @click="togglePublish(page, false)" x-show="page.is_published">Unpublish</button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
            <p class="text-sm mt-3" :class="messageClass" x-text="message"></p>
        </div>
    </div>

    <script>
        function adminClients(){
            return {
                clients: [],
                selectedClient: null,
                pages: [],
                message: '',
                messageClass: '',
                async init(){
                    const allowed = await this.ensureAdmin();
                    if (!allowed) return;
                    await this.loadClients();
                },
                async ensureAdmin(){
                    const res = await fetch('/api/me', { headers: api.headers() });
                    if (res.status === 401) { location.href='/login'; return false; }
                    if (!res.ok) { return false; }
                    const user = await res.json();
                    if (user.role !== 'admin') { location.href='/app/dashboard'; return false; }
                    return true;
                },
                async loadClients(){
                    const res = await fetch('/api/admin/clients', { headers: api.headers() });
                    if (!res.ok) return;
                    this.clients = await res.json();
                    if (this.clients.length && (!this.selectedClient || !this.clients.find(c => c.id === this.selectedClient.id))) {
                        this.selectClient(this.clients[0]);
                    }
                },
                selectClient(client){
                    this.selectedClient = client;
                    this.loadPages();
                },
                async loadPages(){
                    if (!this.selectedClient) return;
                    const res = await fetch(`/api/admin/pages?client_id=${this.selectedClient.id}`, { headers: api.headers() });
                    if (!res.ok) return;
                    this.pages = await res.json();
                },
                async togglePublish(page, publish){
                    const res = await fetch(`/api/admin/pages/${page.id}/publish`, {
                        method: 'POST',
                        headers: { ...api.headers(), 'Content-Type': 'application/json' },
                        body: JSON.stringify({ is_published: publish })
                    });
                    if (!res.ok) {
                        this.message = 'Unable to update publish status';
                        this.messageClass = 'text-red-600';
                        return;
                    }
                    const data = await res.json();
                    page.is_published = data.is_published;
                    this.message = publish ? 'Page published' : 'Page unpublished';
                    this.messageClass = 'text-green-600';
                    if (publish) {
                        setTimeout(() => { this.loadClients(); }, 500);
                    }
                }
            }
        }
    </script>
</x-layouts.app>

