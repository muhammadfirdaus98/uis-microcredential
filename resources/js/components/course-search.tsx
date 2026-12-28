import { Form } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import { index } from '@/routes/courses';

/**
 * Searches in "Browse courses", from any page.
 */
export function CourseSearch({
    search = '',
    keep = {},
    className,
}: {
    search?: string;
    /** The filters that stay on when someone searches. */
    keep?: Record<string, string>;
    className?: string;
}) {
    return (
        <Form
            {...index.form()}
            key={search}
            role="search"
            className={cn('flex max-w-xl gap-2', className)}
        >
            {Object.entries(keep).map(([name, value]) => (
                <input key={name} type="hidden" name={name} value={value} />
            ))}
            <div className="relative flex-1">
                <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                <Input
                    type="search"
                    name="search"
                    defaultValue={search}
                    placeholder="Search by title or code"
                    aria-label="Search courses"
                    className="bg-background pl-9"
                />
            </div>
            <Button type="submit" variant="outline">
                Search
            </Button>
        </Form>
    );
}
