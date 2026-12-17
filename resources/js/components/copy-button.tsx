import { Check, Copy } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useClipboard } from '@/hooks/use-clipboard';

export function CopyButton({ value, label }: { value: string; label: string }) {
    const [copiedText, copy] = useClipboard();
    const isCopied = copiedText === value;

    return (
        <Button
            type="button"
            variant="ghost"
            size="icon"
            aria-label={
                isCopied ? `${label} copied` : `Copy ${label.toLowerCase()}`
            }
            onClick={() => void copy(value)}
        >
            {isCopied ? <Check /> : <Copy />}
        </Button>
    );
}
