export default function TermsPage() {
  return (
    <article className="max-w-3xl mx-auto px-4 sm:px-6 py-12 lg:py-16 space-y-6">
      <header className="space-y-2 border-b border-border pb-6">
        <h1 className="text-3xl font-semibold tracking-[-0.02em] text-foreground">Terms of Service</h1>
        <p className="text-xs text-muted-foreground">Template legal page for frontend demonstration. Last updated December 2026.</p>
      </header>
      <div className="space-y-4 text-sm text-foreground/90 leading-relaxed max-w-[70ch]">
        <p>
          These template terms describe how a SaaS provider and subscribing matrimony bureaus govern software access once connected to a production backend.
        </p>
        <h2 className="text-lg font-semibold text-foreground pt-2">Acceptable Use</h2>
        <p>
          Bureaus agree to collect explicit consent before uploading client photographs, biodata PDFs, identity documents, or family reference contact details.
        </p>
        <h2 className="text-lg font-semibold text-foreground pt-2">Billing Separation</h2>
        <p>
          SaaS subscription charges paid by bureaus to the platform are independent of membership fees negotiated between bureaus and their individual clients.
        </p>
      </div>
    </article>
  );
}
