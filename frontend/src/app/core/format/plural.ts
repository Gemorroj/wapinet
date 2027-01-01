export function pluralRu(count: number, one: string, few: string, many: string): string {
    const mod100 = Math.abs(count) % 100;
    const mod10 = mod100 % 10;

    if (mod100 >= 11 && mod100 <= 14) {
        return many;
    }

    if (1 === mod10) {
        return one;
    }

    if (mod10 >= 2 && mod10 <= 4) {
        return few;
    }

    return many;
}
