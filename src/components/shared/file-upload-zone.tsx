"use client";

import React, { useRef, useState } from "react";
import { UploadCloud, FileText, Trash2, Image as ImageIcon, AlertCircle } from "lucide-react";
import { Button } from "@/components/ui/button";
import { ConfirmDialog } from "@/components/shared/confirm-dialog";
import { UPLOAD_CONSTRAINTS } from "@/config/constants";
import { formatFileSize } from "@/lib/format";
import { clientsService } from "@/services/clients/clients-service";
import type { UploadedFile } from "@/types";
import { toast } from "sonner";

interface FileUploadZoneProps {
  category: UploadedFile["category"];
  clientId?: string;
  label: string;
  kind?: "image" | "document";
  multiple?: boolean;
  files: UploadedFile[];
  onUploaded: (file: UploadedFile) => void;
  onDeleted?: (fileId: string) => void;
}

export function FileUploadZone({
  category,
  clientId,
  label,
  kind = "document",
  multiple = true,
  files,
  onUploaded,
  onDeleted,
}: FileUploadZoneProps) {
  const inputRef = useRef<HTMLInputElement | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [progress, setProgress] = useState<number | null>(null);
  const [deleteTarget, setDeleteTarget] = useState<UploadedFile | null>(null);

  const constraints = UPLOAD_CONSTRAINTS[kind];

  async function handleFiles(fileList: FileList | null) {
    if (!fileList || fileList.length === 0) return;
    setError(null);

    const selected = Array.from(fileList);
    for (const file of selected) {
      if (!(constraints.acceptedTypes as readonly string[]).includes(file.type)) {
        setError(`Unsupported file type for "${file.name}". Allowed: ${constraints.label}.`);
        return;
      }
      if (file.size > constraints.maxBytes) {
        setError(`"${file.name}" exceeds the limit (${constraints.label}).`);
        return;
      }
    }

    for (const file of selected) {
      try {
        setProgress(20);
        const timer = setInterval(() => {
          setProgress((prev) => (prev !== null && prev < 85 ? prev + 18 : prev));
        }, 70);
        const response = await clientsService.uploadFile(file, category, clientId);
        clearInterval(timer);
        setProgress(100);
        onUploaded(response.data);
        toast.success(`Uploaded ${file.name} (mock storage)`);
        setTimeout(() => setProgress(null), 300);
      } catch (err) {
        setProgress(null);
        const msg = err instanceof Error ? err.message : "Upload failed.";
        setError(msg);
        toast.error(msg);
      }
    }

    if (inputRef.current) inputRef.current.value = "";
  }

  return (
    <div className="space-y-3">
      <div className="flex items-center justify-between gap-2">
        <span className="text-xs font-medium text-foreground">{label}</span>
        <span className="text-[11px] text-muted-foreground">{constraints.label}</span>
      </div>

      <button
        type="button"
        onClick={() => inputRef.current?.click()}
        className="w-full rounded-md border border-dashed border-border-strong bg-background/70 hover:bg-surface-muted/60 px-4 py-5 text-center transition-colors cursor-pointer"
      >
        <UploadCloud className="h-5 w-5 mx-auto text-muted-foreground mb-1.5" />
        <p className="text-xs font-medium text-foreground">Click to select file{multiple ? "s" : ""}</p>
        <p className="text-[11px] text-muted-foreground mt-0.5">
          Prepared for multipart/form-data upload to Laravel storage
        </p>
      </button>

      <input
        ref={inputRef}
        type="file"
        multiple={multiple}
        accept={constraints.acceptedTypes.join(",")}
        className="sr-only"
        onChange={(e) => void handleFiles(e.target.files)}
      />

      {progress !== null ? (
        <div className="space-y-1">
          <div className="h-1.5 w-full overflow-hidden rounded bg-surface-muted">
            <div
              className="h-full bg-primary transition-all duration-150"
              style={{ width: `${progress}%` }}
            />
          </div>
          <p className="text-[11px] text-muted-foreground tabular-nums">Uploading {progress}%...</p>
        </div>
      ) : null}

      {error ? (
        <div className="flex items-start gap-2 rounded-[10px] border border-danger/20 bg-danger-soft px-3 py-2 text-xs text-danger">
          <AlertCircle className="h-3.5 w-3.5 shrink-0 mt-0.5" />
          <span>{error}</span>
        </div>
      ) : null}

      {files.length > 0 ? (
        <ul className="divide-y divide-border rounded-md border border-border bg-surface">
          {files.map((file) => {
            const isImage = file.mimeType.startsWith("image/");
            return (
              <li key={file.id} className="flex items-center justify-between gap-3 px-3 py-2">
                <div className="flex items-center gap-2.5 min-w-0">
                  {isImage && file.url.startsWith("blob:") ? (
                    // eslint-disable-next-line @next/next/no-img-element
                    <img
                      src={file.url}
                      alt={file.name}
                      className="h-9 w-9 rounded object-cover border border-border shrink-0"
                    />
                  ) : (
                    <div className="flex h-9 w-9 items-center justify-center rounded bg-surface-muted text-muted-foreground shrink-0">
                      {isImage ? (
                        <ImageIcon className="h-4 w-4" />
                      ) : (
                        <FileText className="h-4 w-4" />
                      )}
                    </div>
                  )}
                  <div className="min-w-0">
                    <p className="text-xs font-medium text-foreground truncate">{file.name}</p>
                    <p className="text-[11px] text-muted-foreground tabular-nums">
                      {formatFileSize(file.sizeBytes)}
                    </p>
                  </div>
                </div>
                {onDeleted ? (
                  <Button
                    variant="ghost"
                    size="icon-sm"
                    aria-label={`Remove ${file.name}`}
                    onClick={() => setDeleteTarget(file)}
                  >
                    <Trash2 className="h-3.5 w-3.5 text-muted-foreground hover:text-danger" />
                  </Button>
                ) : null}
              </li>
            );
          })}
        </ul>
      ) : null}

      <ConfirmDialog
        open={Boolean(deleteTarget)}
        onOpenChange={(open) => !open && setDeleteTarget(null)}
        title="Delete uploaded file?"
        description={
          deleteTarget
            ? `Remove "${deleteTarget.name}" from this profile? In production this calls DELETE /api/v1/clients/{id}/files/{fileId}.`
            : ""
        }
        confirmLabel="Remove File"
        onConfirm={() => {
          if (deleteTarget && onDeleted) {
            onDeleted(deleteTarget.id);
          }
          setDeleteTarget(null);
        }}
      />
    </div>
  );
}
