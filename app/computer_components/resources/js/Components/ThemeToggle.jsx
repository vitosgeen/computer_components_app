/** The click is handled by resources/views/theme-script.blade.php, the same as on the public pages. */
export default function ThemeToggle({ className = '' }) {
    return (
        <button
            type="button"
            data-theme-toggle
            aria-label="Switch between light and dark theme"
            className={'rounded-lg border border-gray-300 p-2 text-gray-900 hover:text-accent ' + className}
        >
            <svg className="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" aria-hidden="true">
                <circle cx="12" cy="12" r="8.5" />
                <path d="M12 3.5a8.5 8.5 0 0 1 0 17z" fill="currentColor" />
            </svg>
        </button>
    );
}
