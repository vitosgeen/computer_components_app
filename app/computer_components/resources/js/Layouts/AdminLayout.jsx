import React from 'react';
import ThemeToggle from '@/Components/ThemeToggle';
import { Link } from '@inertiajs/react';

export default function AdminLayout({ header, children }) {
  return (
    <div className="min-h-screen flex flex-col bg-gray-100">
      {/* Top Navbar */}
      <header className="flex items-center justify-between bg-white shadow p-4">
        <div className="text-xl font-bold">Admin Panel</div>
        <ThemeToggle />
      </header>

      <div className="flex flex-1">
        {/* Sidebar */}
        <aside className="w-64 bg-white border-r border-gray-200 p-4 space-y-2">
          <nav>
            <ul className="space-y-2">
              <li>
                <Link href="/admin/manufacturers" className="text-blue-600 hover:underline">
                  Manufacturers
                </Link>
              </li>
              <li>
                <Link href="/admin/backups" className="text-blue-600 hover:underline">
                  Backups
                </Link>
              </li>
              <li>
                <a href="/" className="text-blue-600 hover:underline">
                  Back to the site
                </a>
              </li>
            </ul>
          </nav>
        </aside>

        {/* Main Content */}
        <main className="flex-1 p-6">
          {header && <h2 className="text-2xl font-semibold mb-4">{header}</h2>}
          {children}
        </main>
      </div>
    </div>
  );
}
