import PrimaryButton from '@/Components/PrimaryButton';
import AdminLayout from '@/Layouts/AdminLayout';
import { Head, router, useForm } from '@inertiajs/react';
import { useEffect } from 'react';

export default function Backups({ connected, busy, stuck, failed, sent }) {
    const { post, processing } = useForm();

    useEffect(() => {
        if (!busy) return;
        const timer = setInterval(() => router.reload(), 5000);
        return () => clearInterval(timer);
    }, [busy]);

    return (
        <AdminLayout header="Backups">
            <Head title="Backups" />

            <div className="max-w-2xl space-y-4 rounded-xl border border-gray-200 bg-white p-6">
                <p>
                    Once a day the database, the settings, the photos and the code go to Google Drive in one encrypted file.
                    Copies are kept for 30 days.
                </p>
                {connected ? (
                    <>
                        <p>
                            <span className="text-gray-600">Last copy: </span>
                            {sent ? <time dateTime={sent.at}>{new Date(sent.at).toLocaleString()}</time> : 'none yet'}
                            {sent && <span className="block text-sm text-gray-600">{sent.name}</span>}
                        </p>
                        <div role="status">
                            {busy && <p>Making a copy and sending it. It takes about a minute.</p>}
                            {stuck && <p className="text-red-600">The copy takes too long. Look at the logs of “backup” and “drive” on the server.</p>}
                            {failed && <p className="text-red-600">{failed} It will be tried again within an hour.</p>}
                        </div>
                        <PrimaryButton type="button" disabled={processing || busy} onClick={() => post(route('backups.store'))}>
                            Make a copy now
                        </PrimaryButton>
                    </>
                ) : (
                    <p>Google Drive is not connected yet. Run drive-setup.sh on the server, as deploy/README.md says.</p>
                )}
            </div>
        </AdminLayout>
    );
}
