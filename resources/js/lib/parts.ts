/** "Category, Name × 3 L: € 36,00", with the category and its comma optional. */
const PART =
    /^(?:(.+?),\s*)?(.+?)\s+×\s+([\d.,]+(?:\s?[a-zA-Z]+)?):\s*€\s*(-?[\d.,]+)$/;

/**
 * Tidies the part lines in maintenance notes for reading; other lines stay as
 * typed.
 */
export function formatParts(notes: string): string {
    return notes
        .split('\n')
        .map((line) => {
            const match = PART.exec(line.trim());

            if (!match) {
                return line;
            }

            const [, category, name, quantity, price] = match;
            const item =
                !category || category.toLowerCase() === name.toLowerCase()
                    ? name
                    : `${category}, ${name}`;

            return `${item} × ${quantity} — € ${price}`;
        })
        .join('\n');
}
