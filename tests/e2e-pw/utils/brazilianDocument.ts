/**
 * Random CPF with valid check digits, formatted as 000.000.000-00.
 * Contacts from Brazil (or without a country) require a unique CPF/CNPJ.
 */
export function generateCpf(): string {
    const digits = Array.from({ length: 9 }, () => Math.floor(Math.random() * 10));

    for (const length of [9, 10]) {
        let sum = 0;

        for (let i = 0; i < length; i++) {
            sum += digits[i] * (length + 1 - i);
        }

        digits.push(((10 * sum) % 11) % 10);
    }

    const cpf = digits.join("");

    return `${cpf.slice(0, 3)}.${cpf.slice(3, 6)}.${cpf.slice(6, 9)}-${cpf.slice(9)}`;
}
