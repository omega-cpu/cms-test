<x-layouts.app :title="'Pages'">
    <div class="flex items-center justify-between mb-4">
        <h1 class="text-xl font-semibold">Your Pages</h1>
        <button id="newPageButton" class="bg-blue-600 text-white px-4 py-2 rounded">New Page</button>
    </div>
    <div class="bg-white rounded shadow">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm" id="pagesTable">
                <thead class="text-left text-gray-500">
                    <tr>
                        <th class="py-2 px-4">Title</th>
                        <th class="py-2 px-4">Slug</th>
                        <th class="py-2 px-4">Created</th>
                        <th class="py-2 px-4">Menu</th>
                        <th class="py-2 px-4">Actions</th>
                    </tr>
                </thead>
                <tbody id="pagesContainer">
                    <tr>
                        <td colspan="5" class="p-6 text-center text-sm text-gray-500" id="pagesStatus">Loading…</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        (function(){
            const statusEl = document.getElementById('pagesStatus');
            const containerEl = document.getElementById('pagesContainer');
            const newPageBtn = document.getElementById('newPageButton');

            const setStatus = (message, classes = 'text-gray-500') => {
                statusEl.textContent = message;
                statusEl.className = `p-6 text-center text-sm ${classes}`;
            };

            async function getProfile(){
                if (!api.token()) {
                    location.href = '/login';
                    return null;
                }
                try {
                    const response = await fetch('/api/me', { headers: api.headers() });
                    if (response.status === 401) {
                        api.clearToken();
                        location.href = '/login';
                        return null;
                    }
                    if (!response.ok) {
                        throw new Error('Profile request failed');
                    }
                    const user = await response.json();
                    if (user.role === 'admin') {
                        location.href = '/admin';
                        return null;
                    }
                    return user;
                } catch (error) {
                    console.error(error);
                    api.clearToken();
                    location.href = '/login';
                    return null;
                }
            }

            function renderPages(pages){
                if (!pages.length) {
                    containerEl.innerHTML = "<tr><td colspan='5' class='p-6 text-center text-sm text-gray-500'>No pages yet. Click “New Page” to create your first page.</td></tr>";
                    return;
                }
                const markup = pages.map(page => {
                    const created = new Date(page.created_at).toLocaleString();
                    const menuLabel = page.is_in_menu ? 'On menu' : 'Not on menu';
                    return `
                        <tr class="border-t">
                            <td class="py-3 px-4">
                                <div class="font-medium">${page.title}</div>
                            </td>
                            <td class="py-3 px-4">/${page.slug}</td>
                            <td class="py-3 px-4 text-xs text-gray-500">${created}</td>
                            <td class="py-3 px-4">
                                <button class="text-sm ${page.is_in_menu ? 'text-green-600' : 'text-gray-600'}" data-action="toggle-menu" data-id="${page.id}" data-state="${page.is_in_menu}">${menuLabel}</button>
                            </td>
                            <td class="py-3 px-4 space-x-3">
                                <a class="text-blue-600 text-sm" href="/app/pages/${page.id}/edit">Edit</a>
                                <a class="text-gray-600 text-sm" href="/preview/${page.preview_token}" target="_blank">Preview</a>
                                <a class="text-green-600 text-sm" href="/page/${page.slug}" target="_blank">View</a>
                            </td>
                        </tr>`;
                }).join('');
                containerEl.innerHTML = markup;
            }

            async function loadPages(){
                setStatus('Loading…');
                try {
                    const response = await fetch('/api/client/pages', { headers: api.headers() });
                    if (response.status === 401) {
                        api.clearToken();
                        location.href = '/login';
                        return;
                    }
                    if (!response.ok) {
                        throw new Error('Failed to load pages');
                    }
                    const pages = await response.json();
                    renderPages(pages);
                } catch (error) {
                    console.error(error);
                    setStatus('Unable to load pages. Please refresh or try again later.', 'text-red-600');
                }
            }

            async function createPage(){
                const title = prompt('Page title');
                if (!title) return;
                try {
                    const response = await fetch('/api/client/pages', {
                        method: 'POST',
                        headers: { ...api.headers(), 'Content-Type': 'application/json' },
                        body: JSON.stringify({ title })
                    });
                    if (!response.ok) {
                        throw new Error('Failed to create page');
                    }
                    await loadPages();
                } catch (error) {
                    console.error(error);
                    alert('Unable to create page. Please try again.');
                }
            }

            newPageBtn.addEventListener('click', createPage);

            document.getElementById('pagesTable').addEventListener('click', async (event) => {
                const target = event.target;
                if (target.dataset.action === 'toggle-menu') {
                    const id = target.dataset.id;
                    const current = target.dataset.state === 'true';
                    try {
                        const response = await fetch(`/api/client/pages/${id}/menu`, {
                            method: 'POST',
                            headers: { ...api.headers(), 'Content-Type': 'application/json' },
                            body: JSON.stringify({ is_in_menu: !current })
                        });
                        if (!response.ok) throw new Error('Menu update failed');
                        const data = await response.json();
                        target.dataset.state = data.is_in_menu ? 'true' : 'false';
                        target.textContent = data.is_in_menu ? 'On menu' : 'Not on menu';
                        target.className = `text-sm ${data.is_in_menu ? 'text-green-600' : 'text-gray-600'}`;
                    } catch (error) {
                        console.error(error);
                        alert('Unable to update menu status.');
                    }
                }
            });

            (async () => {
                const profile = await getProfile();
                if (profile) {
                    await loadPages();
                }
            })();
        })();
    </script>
</x-layouts.app>


