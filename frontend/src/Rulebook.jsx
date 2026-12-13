import React, { useEffect, useState } from "react";

const API = "/api/v1";

function slugify(value) {
  return value
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, "-")
    .replace(/^-|-$/g, "");
}

function renderInline(text, keyPrefix) {
  const pattern = /(\*\*[^*]+\*\*|`[^`]+`|\[[^\]]+\]\([^)]+\)|\*[^*]+\*)/g;
  const parts = text.split(pattern).filter(Boolean);

  return parts.map((part, index) => {
    const key = `${keyPrefix}-${index}`;
    if (part.startsWith("**") && part.endsWith("**")) {
      return <strong key={key}>{part.slice(2, -2)}</strong>;
    }
    if (part.startsWith("`") && part.endsWith("`")) {
      return <code key={key}>{part.slice(1, -1)}</code>;
    }
    if (part.startsWith("*") && part.endsWith("*")) {
      return <em key={key}>{part.slice(1, -1)}</em>;
    }
    const link = part.match(/^\[([^\]]+)\]\(([^)]+)\)$/);
    if (link) {
      const [, label, href] = link;
      const safeHref = href.startsWith("https://") || href.startsWith("http://") ? href : undefined;
      return safeHref ? <a key={key} href={safeHref} target="_blank" rel="noreferrer">{label}</a> : label;
    }
    return part;
  });
}

function parseTableRow(line) {
  return line.trim().replace(/^\|/, "").replace(/\|$/, "").split("|").map((cell) => cell.trim());
}

function MarkdownArticle({ source }) {
  const lines = source.replaceAll("\r", "").split("\n");
  const blocks = [];
  const headings = [];
  let index = 0;

  while (index < lines.length) {
    const line = lines[index];
    if (!line.trim()) {
      index += 1;
      continue;
    }

    const heading = line.match(/^(#{1,3})\s+(.+)$/);
    if (heading) {
      const level = heading[1].length;
      const text = heading[2].replace(/\s+#+\s*$/, "");
      const id = slugify(text);
      headings.push({ id, text, level });
      blocks.push({ type: "heading", level, text, id });
      index += 1;
      continue;
    }

    if (/^```/.test(line)) {
      const code = [];
      index += 1;
      while (index < lines.length && !/^```/.test(lines[index])) {
        code.push(lines[index]);
        index += 1;
      }
      index += 1;
      blocks.push({ type: "code", text: code.join("\n") });
      continue;
    }

    if (line.trimStart().startsWith("|")) {
      const rows = [];
      while (index < lines.length && lines[index].trimStart().startsWith("|")) {
        const row = parseTableRow(lines[index]);
        if (!row.every((cell) => /^:?-{3,}:?$/.test(cell))) rows.push(row);
        index += 1;
      }
      if (rows.length) blocks.push({ type: "table", rows });
      continue;
    }

    const listMatch = line.match(/^\s*(?:([-*])\s+|(\d+)\.\s+)(.*)$/);
    if (listMatch) {
      const ordered = listMatch[2] !== undefined;
      const items = [];
      while (index < lines.length) {
        const item = lines[index].match(/^\s*(?:([-*])\s+|(\d+)\.\s+)(.*)$/);
        if (!item || (item[2] !== undefined) !== ordered) break;
        items.push(item[3]);
        index += 1;
      }
      blocks.push({ type: ordered ? "ordered-list" : "list", items });
      continue;
    }

    if (/^\s*---+\s*$/.test(line)) {
      blocks.push({ type: "rule" });
      index += 1;
      continue;
    }

    const paragraph = [line.trim()];
    index += 1;
    while (index < lines.length && lines[index].trim() && !/^(#{1,3})\s+|^```|^\s*\||^\s*(?:[-*]|\d+\.)\s+|^\s*---+\s*$/.test(lines[index])) {
      paragraph.push(lines[index].trim());
      index += 1;
    }
    blocks.push({ type: "paragraph", text: paragraph.join(" ") });
  }

  return (
    <div className="wiki-layout">
      <aside className="wiki-toc panel">
        <h2>Contents</h2>
        <nav aria-label="Rulebook contents">
          {headings.filter((heading) => heading.level > 1).map((heading, itemIndex) => (
            <a className={`wiki-toc-link level-${heading.level}`} href={`#${heading.id}`} key={`${heading.id}-${itemIndex}`}>
              {heading.text}
            </a>
          ))}
        </nav>
      </aside>
      <article className="wiki-article panel">
        {blocks.map((block, blockIndex) => {
          if (block.type === "heading") {
            const Tag = `h${block.level}`;
            return <Tag id={block.id} key={`${block.id}-${blockIndex}`}>{renderInline(block.text, block.id)}</Tag>;
          }
          if (block.type === "paragraph") {
            return <p key={`p-${blockIndex}`}>{renderInline(block.text, `p-${blockIndex}`)}</p>;
          }
          if (block.type === "list" || block.type === "ordered-list") {
            const Tag = block.type === "ordered-list" ? "ol" : "ul";
            return <Tag key={`list-${blockIndex}`}>{block.items.map((item, itemIndex) => <li key={itemIndex}>{renderInline(item, `li-${blockIndex}-${itemIndex}`)}</li>)}</Tag>;
          }
          if (block.type === "table") {
            const [header, ...rows] = block.rows;
            return (
              <div className="wiki-table-wrap" key={`table-${blockIndex}`}>
                <table className="wiki-table">
                  <thead><tr>{header.map((cell, cellIndex) => <th key={cellIndex}>{renderInline(cell, `th-${blockIndex}-${cellIndex}`)}</th>)}</tr></thead>
                  <tbody>{rows.map((row, rowIndex) => <tr key={rowIndex}>{header.map((_, cellIndex) => <td key={cellIndex}>{renderInline(row[cellIndex] ?? "", `td-${blockIndex}-${rowIndex}-${cellIndex}`)}</td>)}</tr>)}</tbody>
                </table>
              </div>
            );
          }
          if (block.type === "code") return <pre className="wiki-code" key={`code-${blockIndex}`}><code>{block.text}</code></pre>;
          return <hr key={`rule-${blockIndex}`} />;
        })}
      </article>
    </div>
  );
}

export default function RulebookPage() {
  const [source, setSource] = useState("");
  const [error, setError] = useState("");
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    const controller = new AbortController();
    fetch(`${API}/rulebook`, { headers: { Accept: "text/markdown" }, signal: controller.signal })
      .then(async (response) => {
        if (!response.ok) throw new Error(`Unable to load the rulebook (HTTP ${response.status}).`);
        setSource(await response.text());
      })
      .catch((reason) => {
        if (!controller.signal.aborted) setError(reason.message || "Unable to load the rulebook.");
      })
      .finally(() => {
        if (!controller.signal.aborted) setLoading(false);
      });
    return () => controller.abort();
  }, []);

  return (
    <section className="section wiki-section">
      <div className="section-heading">
        <div>
          <h1 className="section-title">Colony Zero Rulebook</h1>
          <p className="wiki-intro">Survival, colonists, buildings, production, hazards, and campaign outcomes. These are the server-side rules that resolve each turn.</p>
        </div>
      </div>
      {loading && <div className="panel loading">LOADING RULEBOOK…</div>}
      {error && <div className="error" role="alert">{error}</div>}
      {source && <MarkdownArticle source={source} />}
    </section>
  );
}
