export default function Logo({ className = 'h-11 w-auto', chip = false }) {
    const image = (
        <img
            src="/assets/brand/logo-coris.png"
            alt="CORIS BOURSE"
            width="124"
            height="44"
            className={className}
        />
    );

    if (!chip) return image;

    return (
        <span className="inline-flex items-center rounded-xl bg-white/10 px-3 py-2 backdrop-blur">
            {image}
        </span>
    );
}
