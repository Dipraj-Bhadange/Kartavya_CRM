export default function CookiesPage() {
  return (
    <article className="max-w-3xl mx-auto px-4 sm:px-6 py-12 lg:py-16 space-y-6">
      <header className="space-y-2 border-b border-border pb-6">
        <h1 className="text-3xl font-semibold tracking-[-0.02em] text-foreground">Cookie Policy</h1>
        <p className="text-xs text-muted-foreground">Template legal page for frontend demonstration. Last updated December 2026.</p>
      </header>
      <div className="space-y-4 text-sm text-foreground/90 leading-relaxed max-w-[70ch]">
        <p>
          In mock demo mode, this application uses browser <code className="font-mono text-xs bg-surface-muted px-1 py-0.5 rounded">localStorage</code> solely to persist sample CRM changes and role selection between refreshes.
        </p>
        <h2 className="text-lg font-semibold text-foreground pt-2">Production Sanctum Cookies</h2>
        <p>
          When integrated with Laravel Sanctum stateful cookie authentication, strictly necessary session and <code className="font-mono text-xs bg-surface-muted px-1 py-0.5 rounded">XSRF-TOKEN</code> cookies are used to authenticate requests and protect against CSRF attacks.
        </p>
      </div>
    </article>
  );
}
