import { Form, Head, Link } from '@inertiajs/react';
import { ArrowRight, ChevronDown } from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import {
    CheckPicture,
    QuarterCircle,
    QuestionsPicture,
    StarPattern,
    StarShape,
    StepArrow,
    StepPicture,
    Tile,
} from '@/components/home-art';
import { HomeCourses } from '@/components/home-courses';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useReveal } from '@/hooks/use-reveal';
import { cn } from '@/lib/utils';
import { index as courseList } from '@/routes/courses';
import { index as verify } from '@/routes/verify';
import type { HomeCourse } from '@/types';

type Props = {
    courses: HomeCourse[];
    featuredLecturers: string[];
    featuredOutcomes: { id: number; description: string }[];
    courseCount: number;
};

const benefits = [
    {
        tile: 'play',
        title: 'Videos, notes and quizzes',
        text: 'Short lessons you can open on your phone or computer.',
    },
    {
        tile: 'clock',
        title: 'Your own pace',
        text: 'Your progress is saved. Stop today and continue tomorrow.',
    },
    {
        tile: 'book',
        title: 'Taught by UIS lecturers',
        text: 'Learn from people who teach the subject at the university.',
    },
    {
        tile: 'check',
        title: 'Clear outcomes',
        text: 'Each course lists what you will be able to do after it.',
    },
] as const;

const certificateSteps = [
    'Complete every lesson',
    'Pass the final exam',
    'Download your certificate',
];

const steps = [
    {
        picture: 'choose',
        title: 'Choose a course',
        text: 'Open a course you like and press Enrol. Log in or create a free account.',
    },
    {
        picture: 'pay',
        title: 'Pay the fee',
        text: 'Transfer the fee and upload your receipt. Free courses skip this step.',
    },
    {
        picture: 'learn',
        title: 'Start learning',
        text: 'We approve your payment and your course opens. Begin with topic 1.',
    },
] as const;

const questions = [
    {
        question: 'Who can join?',
        answer: 'Anyone aged 18 and above. You do not need to be a student of Universiti Islam Selangor.',
    },
    {
        question: 'How long can I open a course?',
        answer: 'Each course page shows its access period, which starts when your course opens. If the time runs out before you finish, you can enrol again and start from the beginning. For a paid course, you pay the full fee again.',
    },
    {
        question: 'How do I pay?',
        answer: 'By bank transfer. Upload your receipt on the payment page, and the course opens after we approve it.',
    },
    {
        question: 'Can I get a refund?',
        answer: 'No. The fee is not refunded, even if you stop or do not finish the course. Read the course page before you enrol.',
    },
    {
        question: 'When do I get the certificate?',
        answer: 'When you finish the course and pass its final exam. Every certificate has a code that anyone can check on this website.',
    },
];

export default function Home({
    courses,
    featuredLecturers,
    featuredOutcomes,
    courseCount,
}: Props) {
    const certificate = useReveal<HTMLDivElement>(0.5);
    const stepList = useReveal<HTMLOListElement>(0.2);

    return (
        <>
            <Head title="Short online courses with a certificate">
                <meta
                    name="description"
                    content="Short online courses from Universiti Islam Selangor. Learn at your own pace and earn a certificate."
                />
            </Head>

            <Section className="flex flex-col items-center py-20 text-center sm:py-24">
                <h1 className="text-4xl leading-[1.05] font-semibold tracking-tighter sm:text-6xl">
                    Learn one skill.
                    <br />
                    Earn a UIS certificate.
                </h1>
                <p className="mt-6 max-w-xl text-lg text-pretty text-muted-foreground">
                    Flexible learning, professional recognition. Short courses
                    from Universiti Islam Selangor that help graduates and
                    professionals build skills for work.
                </p>
                <div className="mt-8 flex flex-wrap justify-center gap-3">
                    <Button size="lg" asChild>
                        <Link href={courseList()}>Browse courses</Link>
                    </Button>
                    <Button size="lg" variant="outline" asChild>
                        <a href="#how-it-works">See how it works</a>
                    </Button>
                </div>
                <p className="mt-6 text-sm text-pretty text-muted-foreground">
                    Open to everyone aged 18 and above. You don't need to be a
                    UIS student.
                </p>
            </Section>

            <Section
                background="bg-accent"
                pattern="text-primary/8"
                className="sm:py-20"
            >
                <SectionTitle>What you get in every course</SectionTitle>
                <p className="mt-3 max-w-xl text-lg text-pretty text-muted-foreground">
                    A micro-credential is a short online course that recognises
                    one specific skill.
                </p>
                <ul className="mt-10 grid gap-x-8 gap-y-9 sm:grid-cols-2 lg:grid-cols-4">
                    {benefits.map(({ tile, title, text }) => (
                        <li key={tile}>
                            <Tile name={tile} className="size-18" />
                            <h3 className="mt-4 text-lg leading-snug font-semibold">
                                {title}
                            </h3>
                            <p className="mt-1.5 text-pretty text-muted-foreground">
                                {text}
                            </p>
                        </li>
                    ))}
                </ul>
            </Section>

            <Section className="sm:py-20">
                <div className="flex flex-wrap items-end justify-between gap-x-6 gap-y-2">
                    <SectionTitle>Start with one of these</SectionTitle>
                    {courseCount > courses.length && (
                        <Link
                            href={courseList()}
                            className="inline-flex items-center gap-1 font-medium text-primary underline-offset-4 hover:underline"
                        >
                            See all {courseCount} courses
                            <ArrowRight className="size-4" />
                        </Link>
                    )}
                </div>
                {courses.length > 0 ? (
                    <HomeCourses
                        courses={courses}
                        featuredLecturers={featuredLecturers}
                        featuredOutcomes={featuredOutcomes}
                    />
                ) : (
                    <p className="mt-3 text-muted-foreground">
                        New courses will appear here.
                    </p>
                )}
            </Section>

            <Section
                background="bg-accent"
                pattern="text-primary/8"
                className="grid items-center gap-16 py-20 sm:py-24 lg:grid-cols-2 lg:gap-24"
            >
                <div
                    ref={certificate}
                    className="group/reveal relative w-full max-w-lg"
                >
                    <QuarterCircle className="absolute -bottom-8 -left-8 size-40 transition-none duration-500 ease-out group-data-[reveal=shown]/reveal:transition-transform group-data-[reveal=waiting]/reveal:translate-x-12 group-data-[reveal=waiting]/reveal:-translate-y-12 sm:-bottom-11 sm:-left-11" />
                    <StarShape className="absolute -top-11 -right-11 size-32 transition-none duration-500 ease-out group-data-[reveal=shown]/reveal:transition-transform group-data-[reveal=waiting]/reveal:-translate-x-14 group-data-[reveal=waiting]/reveal:translate-y-14" />
                    <SampleCertificate course={courses[0]?.title} />
                </div>
                <div>
                    <SectionTitle>
                        Finish the course and take home a certificate
                    </SectionTitle>
                    <p className="mt-4 max-w-md text-lg text-pretty text-muted-foreground">
                        It carries your name, the course title and its own code,
                        so an employer can see that UIS really issued it.
                    </p>
                    <ul className="mt-7 max-w-md divide-y divide-primary/20 border-y border-primary/20">
                        {certificateSteps.map((step) => (
                            <li
                                key={step}
                                className="flex items-center gap-3.5 py-3.5 text-lg font-medium"
                            >
                                <Tile
                                    name="check"
                                    className="size-6.5 shrink-0"
                                />
                                {step}
                            </li>
                        ))}
                    </ul>
                </div>
            </Section>

            <Section
                id="how-it-works"
                background="bg-brand text-brand-foreground"
                pattern="text-white/5"
                className="py-20 sm:py-24"
            >
                <div className="text-center">
                    <SectionTitle>Start learning in 3 steps</SectionTitle>
                    <p className="mt-3 text-lg text-brand-muted">
                        Pick a course, pay the fee, and begin.
                    </p>
                </div>
                <ol
                    ref={stepList}
                    className="group/reveal mx-auto mt-12 grid max-w-md gap-8 lg:max-w-none lg:grid-cols-3 lg:items-start lg:gap-17"
                >
                    {steps.map(({ picture, title, text }, index) => (
                        <li
                            key={picture}
                            className={cn(
                                'relative rounded-xl bg-card text-card-foreground',
                                // One by one, when the visitor scrolls here.
                                'transition-none duration-400 ease-out group-data-[reveal=shown]/reveal:transition group-data-[reveal=waiting]/reveal:translate-y-6 group-data-[reveal=waiting]/reveal:opacity-0',
                                index === 1 && 'lg:mt-14',
                                index === 2 && 'lg:mt-28',
                            )}
                            style={{ transitionDelay: `${index * 350}ms` }}
                        >
                            <StepPicture
                                name={picture}
                                className="block w-full rounded-t-xl"
                            />
                            <div className="px-6 pb-7">
                                <div
                                    aria-hidden
                                    className="relative -mt-9 -ml-1.5 grid size-18 place-items-center text-xl font-semibold text-white"
                                >
                                    <StarShape
                                        color="dark"
                                        className="absolute inset-0"
                                    />
                                    <span className="relative">
                                        {index + 1}
                                    </span>
                                </div>
                                <h3 className="mt-2 text-xl font-semibold">
                                    {title}
                                </h3>
                                <p className="mt-1.5 text-pretty text-muted-foreground">
                                    {text}
                                </p>
                            </div>
                            {index < steps.length - 1 && (
                                <StepArrow
                                    className="absolute top-8 left-full ml-0.5 w-15.5 transition-none duration-300 group-data-[reveal=shown]/reveal:transition-opacity group-data-[reveal=waiting]/reveal:opacity-0 max-lg:hidden"
                                    style={{
                                        transitionDelay: `${index * 350 + 200}ms`,
                                    }}
                                />
                            )}
                        </li>
                    ))}
                </ol>
                <div className="mt-14 text-center">
                    <Button
                        size="lg"
                        className="bg-brand-foreground text-brand hover:bg-brand-muted focus-visible:ring-brand-foreground focus-visible:ring-offset-brand"
                        asChild
                    >
                        <Link href={courseList()}>Browse courses</Link>
                    </Button>
                </div>
            </Section>

            <Section className="pb-0 sm:pt-24 sm:pb-0">
                <div className="grid overflow-hidden rounded-xl bg-credential text-credential-foreground md:grid-cols-[4fr_3fr]">
                    <div className="p-6 sm:p-10 lg:p-12">
                        <SectionTitle>
                            Employers: check a certificate
                        </SectionTitle>
                        <p className="mt-3 max-w-md text-lg text-pretty">
                            Type the check code on the certificate to see if UIS
                            really issued it.
                        </p>
                        <Form {...verify.form()} className="mt-6 max-w-md">
                            <label
                                htmlFor="code"
                                className="text-sm font-semibold"
                            >
                                Check code
                            </label>
                            <div className="mt-2 flex gap-2">
                                <Input
                                    id="code"
                                    name="code"
                                    placeholder="ABCD-EFGH-JKLM"
                                    autoComplete="off"
                                    maxLength={30}
                                    required
                                    className="h-12 border-credential-foreground/60 bg-white text-neutral-900 placeholder:text-neutral-500 dark:bg-white"
                                />
                                <Button
                                    size="lg"
                                    className="bg-brand text-brand-foreground hover:bg-primary-hover dark:hover:bg-brand"
                                >
                                    Check
                                </Button>
                            </div>
                        </Form>
                    </div>
                    <CheckPicture className="w-full md:h-full" />
                </div>
            </Section>

            <Section className="grid gap-6 sm:py-24 lg:grid-cols-[22rem_minmax(0,1fr)] lg:gap-20">
                <div>
                    <SectionTitle>Common questions</SectionTitle>
                    <QuestionsPicture className="mt-8 w-66 max-lg:hidden" />
                </div>
                <div className="divide-y self-start border-y">
                    {questions.map(({ question, answer }, index) => (
                        <details
                            key={question}
                            className="group smooth-details"
                            open={index === 0}
                        >
                            <summary className="flex cursor-pointer list-none items-center justify-between gap-4 rounded-sm py-4 text-lg font-medium outline-none focus-visible:ring-2 focus-visible:ring-ring [&::-webkit-details-marker]:hidden">
                                {question}
                                <ChevronDown className="size-4 shrink-0 text-muted-foreground transition-transform group-open:rotate-180 motion-reduce:transition-none" />
                            </summary>
                            <p className="max-w-prose pb-5 text-muted-foreground">
                                {answer}
                            </p>
                        </details>
                    ))}
                </div>
            </Section>
        </>
    );
}

function Section({
    id,
    background,
    pattern,
    className,
    children,
}: {
    id?: string;
    /** Classes for the full width of the page. */
    background?: string;
    /** The text colour of the stars behind the section. None without it. */
    pattern?: string;
    className?: string;
    children: React.ReactNode;
}) {
    return (
        <section id={id} className={cn('relative overflow-hidden', background)}>
            {pattern && <StarPattern className={pattern} />}
            <div className="relative mx-auto w-full max-w-6xl px-4 sm:px-6">
                <div className={cn('py-14 sm:py-16', className)}>
                    {children}
                </div>
            </div>
        </section>
    );
}

function SectionTitle({ children }: { children: React.ReactNode }) {
    return (
        <h2 className="text-2xl font-semibold tracking-tight text-balance sm:text-4xl">
            {children}
        </h2>
    );
}

/**
 * A drawing of a certificate. The real ones use the templates of the admin panel.
 * It is paper, so it stays white in dark mode.
 */
function SampleCertificate({ course = 'Your course' }: { course?: string }) {
    return (
        <div
            aria-hidden
            className="relative rounded-sm bg-white p-3.5 text-neutral-900 shadow-xl"
        >
            <div className="border border-[#c9a227] px-5 py-7 text-center sm:px-7">
                <AppLogoIcon className="mx-auto h-16 w-auto" />
                <p className="mt-3.5 text-sm text-neutral-600">
                    Universiti Islam Selangor
                </p>
                <p className="mt-4 text-2xl font-semibold tracking-tight">
                    Certificate of Completion
                </p>
                <p className="mt-5 text-sm text-neutral-600">
                    This certifies that
                </p>
                <p className="mx-auto mt-1.5 max-w-72 border-b border-neutral-400 pb-2 text-xl font-medium">
                    Your name here
                </p>
                <p className="mt-3.5 text-sm text-neutral-600">
                    has completed the short course
                </p>
                <p className="mt-1 text-lg font-semibold text-balance text-[#005430]">
                    {course}
                </p>
                <div className="mt-6 flex items-end justify-between gap-4 text-left text-xs leading-normal text-neutral-600">
                    <p>
                        Issued by
                        <br />
                        UIS Micro-credential
                    </p>
                    <p className="text-right">
                        Sample
                        <br />
                        certificate
                    </p>
                </div>
            </div>
        </div>
    );
}
