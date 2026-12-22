import AdminLayout from '@/Layouts/AdminLayout';
import { Head } from '@inertiajs/react';

export default function Index({ manufacturers, hidden }) {
    return (
        <AdminLayout header="Manufacturers">
            <Head title="Manufacturers" />

            <table className="w-full max-w-2xl rounded-xl border border-gray-200 bg-white text-left">
                <thead className="text-gray-600">
                    <tr>
                        <th scope="col" className="px-4 py-3 font-medium">Name</th>
                        <th scope="col" className="px-4 py-3 font-medium">Motherboards</th>
                        <th scope="col" className="px-4 py-3 font-medium">In the builder</th>
                    </tr>
                </thead>
                <tbody>
                    {manufacturers.map((m) => (
                        <tr key={m.id} className="border-t border-gray-200">
                            <td className="px-4 py-3">{m.name}</td>
                            <td className="px-4 py-3">{m.motherboards_count}</td>
                            <td className="px-4 py-3">
                                {hidden.includes(m.name) ? (
                                    'Hidden'
                                ) : (
                                    <a href={route('builder', { step: 'board', maker: m.id })} className="text-accent hover:underline">Shown</a>
                                )}
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </AdminLayout>
    );
}
