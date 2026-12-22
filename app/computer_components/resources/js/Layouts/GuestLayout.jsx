import ApplicationLogo from '@/Components/ApplicationLogo';

export default function GuestLayout({ children }) {
    return (
        <div className="flex min-h-screen flex-col items-center bg-gray-100 pt-6 sm:justify-center sm:pt-0">
            <div>
                <a href="/" aria-label="BuildYourPC, home page">
                    <ApplicationLogo className="h-20 w-20 text-accent" />
                </a>
            </div>

            <div className="mt-6 w-full overflow-hidden border border-gray-200 bg-white px-6 py-6 sm:max-w-md sm:rounded-xl">
                {children}
            </div>
        </div>
    );
}
