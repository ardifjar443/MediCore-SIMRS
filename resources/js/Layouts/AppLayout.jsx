import { Link, router, usePage } from '@inertiajs/react';

export default function AppLayout({ children }) {
    const { props, url } = usePage();
    const user = props.auth?.user;
    const navigation = props.navigation ?? [];
    const currentPath = url.split('?')[0];

    function navLinks() {
        return navigation.map((item) => {
            const active = item.href === '/'
                ? currentPath === '/'
                : currentPath === item.href || currentPath.startsWith(`${item.href}/`);

            return (
                <Link
                    aria-current={active ? 'page' : undefined}
                    className={`flex min-h-9 items-center gap-3 border-l-2 px-3 text-sm transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-teal-700 ${
                        active
                            ? 'border-teal-700 bg-slate-100 font-medium text-slate-900'
                            : 'border-transparent text-slate-600 hover:bg-slate-50 hover:text-slate-900'
                    }`}
                    href={item.href}
                    key={item.href}
                >
                    {active && <span aria-hidden="true" className="h-1.5 w-1.5 rounded-full bg-teal-700" />}
                    {!active && <span aria-hidden="true" className="h-1.5 w-1.5" />}
                    {item.label}
                </Link>
            );
        });
    }

    return (
        <div className="min-h-screen bg-slate-50 text-slate-900 lg:grid lg:grid-cols-[248px_minmax(0,1fr)]">
            <aside className="hidden border-r border-slate-200 bg-white lg:flex lg:flex-col">
                <Link className="border-b border-slate-200 px-6 py-5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-teal-700" href="/">
                    <span className="block text-base font-semibold text-slate-900">MediCore SIMRS</span>
                    <span className="mt-1 block text-xs text-slate-500">Layanan rawat jalan</span>
                </Link>
                <nav aria-label="Navigasi utama" className="flex-1 px-4 py-6">
                    <p className="mb-2 px-3 text-xs font-medium text-slate-500">Menu utama</p>
                    <div className="space-y-1">{navLinks()}</div>
                </nav>
                <div className="border-t border-slate-200 p-4">
                    <p className="truncate text-sm font-medium text-slate-900">{user?.name}</p>
                    <p className="mt-1 truncate text-xs text-slate-500">{user?.email}</p>
                    <button
                        className="mt-4 min-h-9 w-full border border-slate-300 px-3 text-left text-sm text-slate-700 transition-colors hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700"
                        onClick={() => router.post('/logout')}
                        type="button"
                    >
                        Keluar
                    </button>
                </div>
            </aside>

            <div className="min-w-0">
                <header className="sticky top-0 z-10 flex min-h-14 items-center justify-between border-b border-slate-200 bg-white px-4 sm:px-6 lg:px-8">
                    <div className="flex items-center gap-3">
                        <div className="relative lg:hidden">
                            <details>
                                <summary className="flex min-h-9 cursor-pointer list-none items-center border border-slate-300 px-3 text-sm font-medium text-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700">
                                    Menu
                                </summary>
                                <nav aria-label="Navigasi utama" className="absolute left-0 top-11 z-20 min-w-52 border border-slate-200 bg-white p-2 shadow-lg">
                                    <div className="space-y-1">{navLinks()}</div>
                                </nav>
                            </details>
                        </div>
                        <span className="text-sm font-semibold text-slate-900 lg:hidden">MediCore SIMRS</span>
                        <p className="hidden text-sm text-slate-500 lg:block">Sistem informasi manajemen rumah sakit</p>
                    </div>
                    <div className="flex items-center gap-3 lg:hidden">
                        <span className="max-w-36 truncate text-sm text-slate-600">{user?.name}</span>
                        <button
                            className="min-h-9 border border-slate-300 px-3 text-sm text-slate-700 transition-colors hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700"
                            onClick={() => router.post('/logout')}
                            type="button"
                        >
                            Keluar
                        </button>
                    </div>
                </header>
                <main className="mx-auto w-full max-w-[1600px] px-4 py-8 sm:px-6 lg:px-8">
                    {children}
                </main>
            </div>
        </div>
    );
}
