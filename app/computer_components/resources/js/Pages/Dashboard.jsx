import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head } from '@inertiajs/react';

export default function Dashboard({ user, manufacturers }) {
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-2xl font-bold leading-tight text-blue-900">
                    Dashboard
                </h2>
            }
        >
            <Head title="Dashboard" />

            <div className=" bg-gray-50 min-h-screen border-t border-gray-200">
                <div className="mx-auto sm:px-1 lg:px-1">
                    <div className="overflow-hidden bg-white ">
                        <div className="flex flex-col md:flex-row">
                            {/* Left Part */}
                            <div className="md:w-1/5 p-8 border-b md:border-b-0 md:border-r border-gray-200">
                                <h1 className="text-3xl font-bold mb-4 text-gray-900">Panel</h1>
                                <p className="text-gray-700 mb-2">Welcome, {user.name}!</p>
                                <hr/>
                                {/* menu motherboards like manufacturers, motherboards */}
                                <ul className="list-disc list-inside space-y-1 mt-2">
                                    <li className="text-gray-700">
                                        <a href="/admin/manufacturers" className="text-blue-600 hover:underline">Manufacturers</a>
                                    </li>
                                    <li className="text-gray-700">
                                        <a href="/admin/motherboards" className="text-blue-600 hover:underline">Motherboards</a>
                                    </li>
                                </ul>
                            </div>
                            {/* Right Part */}
                            <div className="md:w-4/5 p-8">
                                <h2 className="text-lg font-semibold mb-2">Manufacturers:</h2>
                                <ul className="list-disc list-inside space-y-1">
                                    {manufacturers.map(m => (
                                        <li key={m.id} className="text-gray-700">{m.name}</li>
                                    ))}
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
