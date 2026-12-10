/** Compare normalized editor payloads while retaining explicit null and false values. */
export function delta<T extends object>(before: Partial<T>, after: T): Partial<T> {
  const update: Partial<T> = {};
  for (const key of Object.keys(after) as (keyof T)[]) {
    const value = after[key];
    if (value !== undefined && JSON.stringify(before[key]) !== JSON.stringify(value)) {
      update[key] = value;
    }
  }
  return update;
}
