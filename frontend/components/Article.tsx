/** Renders the small markdown subset the library is written in, as plain React. */
export function ArticleBody({ source }: { source: string }) {
  const blocks = source.trim().split(/\n{2,}/);
  return (
    <div className="prose-baji">
      {blocks.map((block, i) => {
        const lines = block.split("\n").map((l) => l.trim()).filter(Boolean);
        if (lines[0]?.startsWith("## ")) {
          const rest = lines.slice(1);
          return (
            <div key={i}>
              <h2>{lines[0].slice(3)}</h2>
              {rest.length > 0 && <Block lines={rest} />}
            </div>
          );
        }
        return <Block key={i} lines={lines} />;
      })}
    </div>
  );
}

function Block({ lines }: { lines: string[] }) {
  if (lines.every((l) => l.startsWith("- "))) {
    return <ul>{lines.map((l, i) => <li key={i}>{l.slice(2)}</li>)}</ul>;
  }
  return <p>{lines.join(" ")}</p>;
}
