export default function Checkbox({ className = '', ...props }) {
    return (
        <input
            {...props}
            type="checkbox"
            className={
                'rounded border-gray-300 bg-white text-accent-fill checked:bg-accent-fill focus:ring-offset-surface shadow-sm focus:ring-indigo-500 ' +
                className
            }
        />
    );
}
