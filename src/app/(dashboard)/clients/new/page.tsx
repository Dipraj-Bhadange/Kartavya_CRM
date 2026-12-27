import React from "react";
import Link from "next/link";
import { ArrowLeft } from "lucide-react";
import { PageHeader } from "@/components/shared/page-header";
import { ClientForm } from "@/components/features/clients/client-form";
import { Button } from "@/components/ui/button";

export default function NewClientPage() {
  return (
    <div>
      <PageHeader
        title="Add client profile"
        description="Complete all relevant sections. Files upload to mock storage and map cleanly to Laravel multipart requests."
        actions={
          <Button variant="outline" size="sm" asChild>
            <Link href="/clients">
              <ArrowLeft className="h-3.5 w-3.5" />
              Back to Clients
            </Link>
          </Button>
        }
      />
      <ClientForm />
    </div>
  );
}
