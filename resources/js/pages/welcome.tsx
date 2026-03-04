import { dashboard, login } from '@/routes';
import { folder } from '@/routes'
import { type SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';

export default function Welcome() {
    const { auth } = usePage<SharedData>().props;

    return (
        <>
            <Head title="Welcome">
                <link rel="preconnect" href="https://fonts.bunny.net" />
                <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet" />
            </Head>
            <div className="flex min-h-screen flex-col bg-gradient-to-br from-slate-900 via-slate-800 to-slate-900">
                {/* Header */}
                <header className="w-full px-6 py-4">
                    <nav className="mx-auto flex max-w-7xl items-center justify-between">
                        <div className="flex items-center gap-3">
                            {/* VDI Logo */}
                            <div className="flex h-10 w-10 items-center justify-center rounded-xl">
                                <AppLogoIcon className="size-5 fill-current text-white dark:text-black" />
                            </div>
                            <span className="text-xl font-semibold text-white">Files System</span>
                        </div>
                        <div className="flex items-center gap-3">
                        {auth.user ? (
                            <Link
                                href={folder()}
                                    className="rounded-lg bg-emerald-500 px-5 py-2.5 text-sm font-medium text-white transition-all hover:bg-emerald-400 hover:shadow-lg hover:shadow-emerald-500/25"
                            >
                                Dashboard
                            </Link>
                        ) : (
                            <>
                                <Link
                                    href={login()}
                                        className="rounded-lg bg-emerald-500 px-5 py-2.5 text-sm font-medium text-white transition-all hover:bg-emerald-400 hover:shadow-lg hover:shadow-emerald-500/25"
                                    >
                                        Đăng nhập
                                </Link>
                            </>
                        )}
                        </div>
                    </nav>
                </header>

                {/* Main Content */}
                <main className="flex flex-1 flex-col items-center justify-center px-6 py-20">
                    <div className="mx-auto max-w-4xl text-center">
                        {/* Title */}
                        <h1 className="mb-4 bg-gradient-to-r from-white via-slate-200 to-slate-400 bg-clip-text text-5xl font-bold tracking-tight text-transparent sm:text-6xl lg:text-7xl">
                            VDI File Management
                        </h1>

                        {/* Subtitle */}
                        <p className="mb-8 text-xl text-slate-400 sm:text-2xl">
                            Hệ thống quản lý tài liệu thông minh
                        </p>

                        {/* CTA Button */}
                        <Link
                            href={auth.user ? folder() : login()}
                            className="inline-flex items-center justify-center rounded-xl bg-gradient-to-r from-emerald-500 to-teal-500 px-8 py-4 text-base font-semibold text-white shadow-lg shadow-emerald-500/25 transition-all hover:from-emerald-400 hover:to-teal-400 hover:shadow-xl hover:shadow-emerald-500/30"
                        >
                            {auth.user ? 'Đi tới Dashboard' : 'Đăng nhập'}
                            <svg className="ml-2 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M13 7l5 5m0 0l-5 5m5-5H6" />
                            </svg>
                        </Link>
                        </div>
                    </main>

                {/* Footer */}
                <footer className="border-t border-slate-800 px-6 py-8">
                    <div className="mx-auto max-w-7xl text-center">
                        <p className="text-sm text-slate-500">
                            © {new Date().getFullYear()} VDI File Management. All rights reserved.
                        </p>
                </div>
                </footer>
            </div>
        </>
    );
}
