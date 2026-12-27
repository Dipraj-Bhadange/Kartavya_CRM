export function exportToCsv<T extends Record<string, unknown>>(
  filename: string,
  rows: T[],
  columns: { key: keyof T; label: string }[]
): void {
  if (typeof window === "undefined") return;
  const header = columns.map((col) => escapeCsvValue(col.label)).join(",");
  const body = rows.map((row) =>
    columns
      .map((col) => {
        const raw = row[col.key];
        return escapeCsvValue(raw == null ? "" : String(raw));
      })
      .join(",")
  );
  const csv = [header, ...body].join("\n");
  const blob = new Blob([csv], { type: "text/csv;charset=utf-8;" });
  const url = URL.createObjectURL(blob);
  const anchor = document.createElement("a");
  anchor.href = url;
  anchor.download = filename.endsWith(".csv") ? filename : `${filename}.csv`;
  document.body.appendChild(anchor);
  anchor.click();
  document.body.removeChild(anchor);
  URL.revokeObjectURL(url);
}

function escapeCsvValue(value: string): string {
  const sanitized = value.replaceAll('"', '""');
  if (/[",\n\r]/.test(sanitized)) {
    return `"${sanitized}"`;
  }
  return sanitized;
}
