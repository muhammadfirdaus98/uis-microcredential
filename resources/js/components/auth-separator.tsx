import { Separator } from '@/components/ui/separator';

export default function AuthSeparator({
    children = 'Or continue with email',
}: {
    children?: string;
}) {
    return (
        <div className="relative">
            <div className="absolute inset-0 flex items-center">
                <Separator className="w-full" />
            </div>
            <div className="relative flex justify-center text-xs uppercase">
                <span className="bg-background px-2 text-muted-foreground">
                    {children}
                </span>
            </div>
        </div>
    );
}
