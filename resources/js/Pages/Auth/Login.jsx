import { Head, useForm } from '@inertiajs/react';

export default function Login() {
    const form = useForm({
        email: '',
        password: '',
    });

    function submit(event) {
        event.preventDefault();
        form.post('/login');
    }

    return (
        <>
            <Head title="Masuk" />
            <main className="flex min-h-screen items-center justify-center bg-slate-50 px-4 py-12">
                <section className="w-full max-w-md rounded-xl border border-slate-200 bg-white p-8 shadow-sm">
                    <p className="text-sm font-medium text-teal-700">MediCore SIMRS</p>
                    <h1 className="mt-2 text-2xl font-semibold text-slate-900">Masuk ke akun</h1>
                    <p className="mt-2 text-sm text-slate-600">Gunakan akun yang diberikan administrator.</p>

                    <form className="mt-8 space-y-5" onSubmit={submit}>
                        <div>
                            <label className="block text-sm font-medium text-slate-700" htmlFor="email">
                                Email
                            </label>
                            <input
                                autoComplete="username"
                                className="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-slate-900 shadow-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/20"
                                id="email"
                                name="email"
                                onChange={(event) => form.setData('email', event.target.value)}
                                required
                                type="email"
                                value={form.data.email}
                            />
                            {form.errors.email && (
                                <p className="mt-1 text-sm text-red-700" role="alert">{form.errors.email}</p>
                            )}
                        </div>

                        <div>
                            <label className="block text-sm font-medium text-slate-700" htmlFor="password">
                                Kata sandi
                            </label>
                            <input
                                autoComplete="current-password"
                                className="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-slate-900 shadow-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/20"
                                id="password"
                                name="password"
                                onChange={(event) => form.setData('password', event.target.value)}
                                required
                                type="password"
                                value={form.data.password}
                            />
                            {form.errors.password && (
                                <p className="mt-1 text-sm text-red-700" role="alert">{form.errors.password}</p>
                            )}
                        </div>

                        <button
                            className="w-full rounded-md bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800 focus:outline-none focus:ring-2 focus:ring-teal-700 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                            disabled={form.processing}
                            type="submit"
                        >
                            {form.processing ? 'Memproses...' : 'Masuk'}
                        </button>
                    </form>
                </section>
            </main>
        </>
    );
}
