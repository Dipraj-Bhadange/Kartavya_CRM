export default function PrivacyPage() {
  return (
    <article className="max-w-3xl mx-auto px-4 sm:px-6 py-12 lg:py-16 space-y-6">
      <header className="space-y-2 border-b border-border pb-6">
        <h1 className="text-3xl font-semibold tracking-[-0.02em] text-foreground">Privacy Policy</h1>
        <p className="text-xs text-muted-foreground">Template legal page for frontend demonstration. Last updated December 2026.</p>
      </header>
      <div className="space-y-4 text-sm text-foreground/90 leading-relaxed max-w-[70ch]">
        <p>
          This application is a frontend-only demonstration using synthetic Indian matrimonial records stored locally in your browser. No real personal data is transmitted to external servers.
        </p>
        <h2 className="text-lg font-semibold text-foreground pt-2">Data Ownership in Production</h2>
        <p>
          When deployed with a Laravel 13+ backend, each matrimonial bureau remains the data controller for its client dossiers, family contacts, horoscope records, and uploaded verification documents.
        </p>
        <h2 className="text-lg font-semibold text-foreground pt-2">Security & Access Control</h2>
        <p>
          Tenant isolation, authentication, encryption at rest, and role-based permissions must be enforced server-side by the Laravel API prior to onboarding real clients.
        </p>
      </div>
    </article>
  );
}
