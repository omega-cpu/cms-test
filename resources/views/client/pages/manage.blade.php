<x-layouts.app :title="'Manage Pages'">
    <div class="space-y-6" x-data="clientManagePages()" x-init="init()">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-xl font-semibold">Manage Pages</h1>
                <p class="text-sm text-gray-500">Toggle menu visibility, publish pages, and jump to editing.</p>
            </div>
            <button class="bg-blue-600 text-white px-4 py-2 rounded" @click="createPage">New Page</button>
        </div>

        <div class="bg-white p-4 rounded shadow">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
                <div>
                    <div class="text-gray-500">Total Pages</div>
                    <div class="text-2xl font-semibold" x-text="metrics.total"></div>
                </div>
                <div>
                    <div class="text-gray-500">Published</div>
                    <div class="text-2xl font-semibold" x-text="metrics.published"></div>
                </div>
                <div>
                    <div class="text-gray-500">Drafts</div>
                    <div class="text-2xl font-semibold" x-text="metrics.draft"></div>
                </div>
                <div>
                    <div class="text-gray-500">In Navigation</div>
                    <div class="text-2xl font-semibold" x-text="metrics.menu"></div>
                </div>
            </div>
        </div>

        <div class="bg-white rounded shadow overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="text-left text-gray-500">
                    <tr>
                        <th class="py-2 px-4">Title</th>
                        <th class="py-2 px-4">Slug</th>
                        <th class="py-2 px-4">Created</th>
                        <th class="py-2 px-4">Published</th>
                        <th class="py-2 px-4">Menu</th>
                        <th class="py-2 px-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-if="pages.length === 0">
                        <tr>
                            <td colspan="6" class="p-6 text-center text-sm text-gray-500">No pages yet. Click "New Page" to create one.</td>
                        </tr>
                    </template>
                    <template x-for="page in pages" :key="page.id">
                        <tr class="border-t">
                            <td class="py-3 px-4">
                                <div class="font-medium" x-text="page.title"></div>
                            </td>
                            <td class="py-3 px-4" x-text="'/' + page.slug"></td>
                            <td class="py-3 px-4 text-xs text-gray-500" x-text="formatDate(page.created_at)"></td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-1 rounded text-xs" :class="page.is_published ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700'" x-text="page.is_published ? 'Published' : 'Draft'"></span>
                            </td>
                            <td class="py-3 px-4">
                                <button class="text-sm" :class="page.is_in_menu ? 'text-green-600' : 'text-gray-600'" @click="toggleMenu(page)">
                                    <span x-text="page.is_in_menu ? 'On menu' : 'Add to menu'"></span>
                                </button>
                            </td>
                            <td class="py-3 px-4 space-x-3">
                                <a class="text-blue-600 text-sm" :href="'/app/pages/' + page.id + '/edit'">Edit</a>
                                <a class="text-gray-600 text-sm" :href="'/preview/' + page.preview_token" target="_blank">Preview</a>
                                <a class="text-green-600 text-sm" :href="'/page/' + page.slug" target="_blank">View</a>
                                <button class="text-sm" :class="page.is_published ? 'text-red-600' : 'text-green-600'" @click="togglePublish(page)">
                                    <span x-text="page.is_published ? 'Unpublish' : 'Publish'"></span>
                                </button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        <p class="text-sm" :class="messageClass" x-text="message"></p>
    </div>

    <script>
        function clientManagePages(){
            return {
                pages: [],
                metrics: { total: 0, published: 0, draft: 0, menu: 0 },
                message: '',
                messageClass: '',
                async init(){
                    const ok = await this.ensureClient();
                    if (!ok) return;
                    await this.loadPages();
                },
                async ensureClient(){
                    try {
                        const res = await fetch('/api/me', { headers: api.headers() });
                        if (res.status === 401) { api.clearToken(); location.href = '/login'; return false; }
                        if (!res.ok) throw new Error('Profile error');
                        const user = await res.json();
                        if (user.role === 'admin') { location.href = '/admin'; return false; }
                        return true;
                    } catch (error) {
                        console.error(error);
                        api.clearToken();
                        location.href = '/login';
                        return false;
                    }
                },
                formatDate(date){
                    return new Date(date).toLocaleString();
                },
                calculateMetrics(){
                    this.metrics.total = this.pages.length;
                    this.metrics.published = this.pages.filter(p => p.is_published).length;
                    this.metrics.draft = this.pages.filter(p => !p.is_published).length;
                    this.metrics.menu = this.pages.filter(p => p.is_in_menu).length;
                },
                async loadPages(){
                    try {
                        const res = await fetch('/api/client/pages', { headers: api.headers() });
                        if (res.status === 401) { api.clearToken(); location.href = '/login'; return; }
                        if (!res.ok) throw new Error('Failed to load pages');
                        this.pages = await res.json();
                        this.calculateMetrics();
                    } catch (error) {
                        console.error(error);
                        this.message = 'Unable to load pages.';
                        this.messageClass = 'text-red-600';
                    }
                },
                async createPage(){
                    const title = prompt('Page title');
                    if (!title) return;
                    try {
                        const res = await fetch('/api/client/pages', {
                            method: 'POST',
                            headers: { ...api.headers(), 'Content-Type': 'application/json' },
                            body: JSON.stringify({ title })
                        });
                        if (!res.ok) throw new Error('Failed to create page');
                        const page = await res.json();
                        this.pages.unshift(page);
                        this.calculateMetrics();
                        this.message = 'Page created. Click edit to customize it.';
                        this.messageClass = 'text-green-600';
                    } catch (error) {
                        console.error(error);
                        this.message = 'Unable to create page.';
                        this.messageClass = 'text-red-600';
                    }
                },
                async toggleMenu(page){
                    try {
                        const res = await fetch(`/api/client/pages/${page.id}/menu`, {
                            method: 'POST',
                            headers: { ...api.headers(), 'Content-Type': 'application/json' },
                            body: JSON.stringify({ is_in_menu: !page.is_in_menu })
                        });
                        if (!res.ok) throw new Error('Menu update failed');
                        const data = await res.json();
                        page.is_in_menu = data.is_in_menu;
                        this.calculateMetrics();
                        this.message = page.is_in_menu ? 'Page added to menu.' : 'Page removed from menu.';
                        this.messageClass = 'text-green-600';
                    } catch (error) {
                        console.error(error);
                        this.message = 'Unable to update menu status.';
                        this.messageClass = 'text-red-600';
                    }
                },
                async togglePublish(page){
                    try {
                        const res = await fetch(`/api/client/pages/${page.id}`, {
                            method: 'PUT',
                            headers: { ...api.headers(), 'Content-Type': 'application/json' },
                            body: JSON.stringify({ is_published: !page.is_published })
                        });
                        if (!res.ok) throw new Error('Publish update failed');
                        const updated = await res.json();
                        page.is_published = updated.is_published;
                        this.calculateMetrics();
                        this.message = page.is_published ? 'Page published.' : 'Page unpublished.';
                        this.messageClass = 'text-green-600';
                    } catch (error) {
                        console.error(error);
                        this.message = 'Unable to change publish status.';
                        this.messageClass = 'text-red-600';
                    }
                }
            }
        }
    </script>
</x-layouts.app>

