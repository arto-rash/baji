import Link from "next/link";

export default function NotFound() {
  return (
    <div className="wrap pt-20">
      <h1 className="head-lg italic text-nar">404</h1>
      <Link href="/" className="link mt-4 inline-block">baji</Link>
    </div>
  );
}
