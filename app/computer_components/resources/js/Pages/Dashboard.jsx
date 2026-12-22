import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, usePage } from '@inertiajs/react';

export default function Dashboard() {
    const user = usePage().props.auth.user;

    return (
        <AuthenticatedLayout header={<h2 className="text-2xl font-bold leading-tight text-gray-900">Dashboard</h2>}>
            <Head title="Dashboard" />

            <div className="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
                <div className="rounded-xl border border-gray-200 bg-white p-6">
                    <p className="text-lg">Welcome, {user.name}!</p>
                    <ul className="mt-4 space-y-2">
                        <li>
                            <a href={route('builder')} className="text-accent hover:underline">Start a build</a>
                        </li>
                        {user.is_admin && (
                            <li>
                                <Link href={route('manufacturers.index')} className="text-accent hover:underline">Manufacturers</Link>
                            </li>
                        )}
                    </ul>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
