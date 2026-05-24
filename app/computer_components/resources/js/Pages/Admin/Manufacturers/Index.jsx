import React from 'react';
import { Head } from '@inertiajs/react';
import AdminLayout from '@/Layouts/AdminLayout';

export default function Index({ manufacturers }) {
  return (
    <AdminLayout header="Manufacturers">
      <Head title="Manufacturers" />

      <ul className="space-y-1">
        {manufacturers.map(m => (
            <li key={m.id} className="text-gray-700">{m.name} 
                <a href={`/admin/manufacturers/${m.id}/edit`} className="text-blue-600 hover:underline">Edit</a>
            </li>
        ))}
      </ul>
    </AdminLayout>
  );
}
