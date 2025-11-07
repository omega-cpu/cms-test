<x-layouts.app :title="'Edit Page'">
    <div x-data="editor()" x-init="init()" class="grid md:grid-cols-2 gap-6">
        <div class="bg-white p-4 rounded shadow space-y-4">
            <h2 class="font-semibold text-lg">Customize</h2>
            <div>
                <label class="block text-sm">Title</label>
                <input x-model="page.title" class="mt-1 w-full border rounded p-2" />
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm">Primary</label>
                    <input type="color" x-model="colors.primary_color" class="mt-1 w-full h-10" />
                </div>
                <div>
                    <label class="block text-sm">Secondary</label>
                    <input type="color" x-model="colors.secondary_color" class="mt-1 w-full h-10" />
                </div>
                <div>
                    <label class="block text-sm">Background</label>
                    <input type="color" x-model="colors.background_color" class="mt-1 w-full h-10" />
                </div>
                <div>
                    <label class="block text-sm">Text</label>
                    <input type="color" x-model="colors.text_color" class="mt-1 w-full h-10" />
                </div>
            </div>
            <div>
                <label class="block text-sm">Theme</label>
                <select x-model.number="page.theme_id" class="mt-1 w-full border rounded p-2">
                    <template x-for="t in themes" :key="t.id">
                        <option :value="t.id" x-text="t.name"></option>
                    </template>
                </select>
            </div>
            <div>
                <label class="block text-sm">Hero title</label>
                <input x-model="content.hero_title" class="mt-1 w-full border rounded p-2" />
            </div>
            <div>
                <label class="block text-sm">Hero subtitle</label>
                <input x-model="content.hero_subtitle" class="mt-1 w-full border rounded p-2" />
            </div>
            <div>
                <label class="block text-sm">Section title</label>
                <input x-model="content.section_title" class="mt-1 w-full border rounded p-2" />
            </div>
            <div>
                <label class="block text-sm">Section body</label>
                <textarea x-model="content.section_body" class="mt-1 w-full border rounded p-2" rows="3"></textarea>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm">Logo</label>
                    <input type="file" id="logo" />
                </div>
                <div>
                    <label class="block text-sm">Background image</label>
                    <input type="file" id="background" />
                </div>
            </div>
            <div class="flex gap-3">
                <button @click="save()" class="bg-blue-600 text-white px-4 py-2 rounded">Save</button>
                <button @click="preview()" class="bg-gray-700 text-white px-4 py-2 rounded">Preview</button>
                <button @click="publish()" class="bg-green-600 text-white px-4 py-2 rounded">Publish</button>
            </div>
            <p x-text="message" class="text-sm text-gray-600"></p>
        </div>
        <div class="bg-white rounded shadow overflow-hidden">
            <iframe id="preview" class="w-full h-[700px]"></iframe>
        </div>
    </div>
    <script>
        function editor(){
            return {
                page: {}, content: {}, colors: {}, themes: [], message: '',
                async init(){
                    if (!(await this.ensureClient())) {
                        return;
                    }
                    const id = window.location.pathname.split('/').slice(-2, -1)[0];
                    const [pRes, tRes] = await Promise.all([
                        fetch('/api/client/pages/'+id, { headers: api.headers() }),
                        fetch('/api/themes', { headers: api.headers() }),
                    ]);
                    if (pRes.status===401) return location.href='/login';
                    this.page = await pRes.json();
                    this.content = this.page.content_json || {};
                    this.colors = this.page.color_overrides || {};
                    this.themes = await tRes.json();
                    this.render();
                    this.bindUploads();
                },
                bindUploads(){
                    const logoInput = document.getElementById('logo');
                    const backgroundInput = document.getElementById('background');
                    if (logoInput) {
                        logoInput.addEventListener('change', (e) => {
                            if (e.target.files[0]) {
                                this.uploadFile('logo', e.target.files[0]);
                            }
                        });
                    }
                    if (backgroundInput) {
                        backgroundInput.addEventListener('change', (e) => {
                            if (e.target.files[0]) {
                                this.uploadFile('background', e.target.files[0]);
                            }
                        });
                    }
                },
                async render(){
                    const logo = this.page.logo_path ? '/storage/' + this.page.logo_path : '';
                    const bgImage = this.page.background_image_path ? `background:url('/storage/${this.page.background_image_path}') center/cover;` : '';
                    const html = `<!doctype html><html><head><meta charset='utf-8'><style>
                        :root { --primary: ${this.colors.primary_color || '#000'}; --secondary: ${this.colors.secondary_color || '#6b7280'}; --bg: ${this.colors.background_color || '#fff'}; --text: ${this.colors.text_color || '#111'}; }
                        body { background: var(--bg); color: var(--text); font-family: system-ui, sans-serif; margin: 0; }
                        header { padding: 20px; background: var(--primary); color: #fff; display:flex; align-items:center; gap:12px; }
                        header img { height:48px; }
                        .btn { background: var(--secondary); color: #fff; padding: 8px 12px; border-radius: 6px; text-decoration: none; }
                        main { padding: 24px; max-width: 960px; margin: 0 auto; }
                        .hero { padding: 40px 0; }
                        .section { padding: 24px 0; border-top: 1px solid #e5e7eb; }
                    </style></head><body>
                    <header>
                        ${logo ? `<img src="${logo}" alt="logo" />` : ''}
                        <div>${this.page.title || 'My Page'}</div>
                        <div style='margin-left:auto'><a class='btn' href='#'>Contact</a></div>
                    </header>
                    <main>
                        <section class='hero' style="${bgImage}">
                            <h1>${this.content.hero_title || 'Welcome'}</h1>
                            <p>${this.content.hero_subtitle || 'Your customizable page.'}</p>
                        </section>
                        <section class='section'>
                            <h2>${this.content.section_title || 'About'}</h2>
                            <p>${this.content.section_body || 'Edit this content from your dashboard.'}</p>
                        </section>
                    </main>
                    </body></html>`;
                    const frame = document.getElementById('preview');
                    const doc = frame.contentDocument || frame.contentWindow.document;
                    doc.open(); doc.write(html); doc.close();
                },
                async save(showMessage = true){
                    const id = this.page.id;
                    const res = await fetch('/api/client/pages/'+id, { method: 'PUT', headers: { ...api.headers(), 'Content-Type': 'application/json' }, body: JSON.stringify({ title: this.page.title, theme_id: this.page.theme_id, content_json: this.content, color_overrides: this.colors }) });
                    if (res.ok) {
                        const data = await res.json();
                        this.page = data;
                        if (!this.page.preview_token) {
                            this.page.preview_token = data.preview_token;
                        }
                        this.render();
                        if (showMessage) {
                            this.message = 'Saved';
                        }
                        return true;
                    } else {
                        if (showMessage) {
                            this.message = 'Save failed';
                        }
                        return false;
                    }
                },
                async publish(){
                    const id = this.page.id;
                    const res = await fetch('/api/client/pages/'+id, { method: 'PUT', headers: { ...api.headers(), 'Content-Type': 'application/json' }, body: JSON.stringify({ is_published: true }) });
                    if (res.ok) {
                        this.page = await res.json();
                        this.render();
                        this.message = 'Published';
                    } else {
                        this.message = 'Publish failed';
                    }
                },
                async preview(){
                    const previewWindow = window.open('', '_blank');
                    const saved = await this.save(false);
                    if (saved && this.page.preview_token) {
                        if (previewWindow) {
                            previewWindow.location = '/preview/' + this.page.preview_token;
                            this.message = 'Preview opened in new tab';
                        } else {
                            window.open('/preview/' + this.page.preview_token, '_blank');
                            this.message = 'Preview opened';
                        }
                    } else {
                        if (previewWindow) {
                            previewWindow.close();
                        }
                        if (!this.page.preview_token) {
                            this.message = 'Preview token missing';
                        } else {
                            this.message = 'Unable to open preview';
                        }
                    }
                },
                async uploadFile(type, file){
                    const id = this.page.id;
                    const form = new FormData();
                    form.append(type, file);
                    const headers = api.headers();
                    const res = await fetch('/api/client/pages/'+id+'/upload', {
                        method: 'POST',
                        headers,
                        body: form,
                    });
                    if (res.ok) {
                        this.page = await res.json();
                        this.render();
                        this.message = type === 'logo' ? 'Logo updated' : 'Background updated';
                    } else {
                        this.message = 'Upload failed';
                    }
                },
                async ensureClient() {
                    const me = await fetch('/api/me', { headers: api.headers() });
                    if (me.status === 401) { location.href='/login'; return false; }
                    if (me.ok) {
                        const user = await me.json();
                        if (user.role === 'admin') { location.href='/admin'; return false; }
                    }
                    return true;
                }
            }
        }
    </script>
</x-layouts.app>


