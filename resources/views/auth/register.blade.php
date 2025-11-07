<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Register</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <div class="min-h-screen flex items-center justify-center p-6">
        <div class="bg-white p-8 rounded-lg shadow w-full max-w-md">
            <h1 class="text-xl font-semibold mb-6">Register</h1>
            <form id="registerForm" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium">Name</label>
                    <input name="name" type="text" class="mt-1 w-full border rounded p-2" required />
                </div>
                <div>
                    <label class="block text-sm font-medium">Email</label>
                    <input name="email" type="email" class="mt-1 w-full border rounded p-2" required />
                </div>
                <div>
                    <label class="block text-sm font-medium">Password</label>
                    <input name="password" type="password" class="mt-1 w-full border rounded p-2" required />
                </div>
                <button class="w-full bg-blue-600 text-white py-2 rounded">Create account</button>
            </form>
            <p class="text-sm mt-4">Have an account? <a href="/login" class="text-blue-600">Login</a></p>
            <p id="error" class="text-sm text-red-600 mt-3"></p>
        </div>
    </div>
    <script>
        const form = document.getElementById('registerForm');
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(form);
            const body = { name: fd.get('name'), email: fd.get('email'), password: fd.get('password') };
            const res = await fetch('/api/register', { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' }, body: JSON.stringify(body) });
            const data = await res.json();
            if (!res.ok) {
                document.getElementById('error').textContent = (data.errors && Object.values(data.errors).flat().join(' ')) || 'Registration failed';
                return;
            }
            localStorage.setItem('token', data.token);
            location.href = '/app/dashboard';
        });
    </script>
</body>
</html>


