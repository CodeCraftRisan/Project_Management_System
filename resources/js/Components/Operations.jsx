import { Head, Link } from "@inertiajs/react";
import { useEffect, useRef } from "react";
import { XMarkIcon } from "@heroicons/react/24/outline";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout";

export const money = (value) =>
  new Intl.NumberFormat("en-BD", {
    style: "currency",
    currency: "BDT",
    maximumFractionDigits: 2,
  }).format(Number(value) / 100);

export function Page({ title, caption, action, children }) {
  return (
    <AuthenticatedLayout>
      <Head title={title} />
      <div className="ops">
        <div className="bar">
          <div>
            <h1>{title}</h1>
            <p>{caption}</p>
          </div>
          {action}
        </div>
        {children}
      </div>
    </AuthenticatedLayout>
  );
}

export function Field({ form, name, label, options, ...props }) {
  const common = {
    name,
    value: form.data[name] ?? "",
    required: true,
    onChange: (e) => form.setData(name, e.target.value),
    ...props,
  };
  return (
    <label>
      {label}
      {options ? (
        <select {...common}>
          {options.map(([value, text]) => (
            <option key={value} value={value}>
              {text}
            </option>
          ))}
        </select>
      ) : (
        <input {...common} />
      )}
      {form.errors[name] && (
        <span className="error" role="alert">
          {form.errors[name]}
        </span>
      )}
    </label>
  );
}

export function Editor({
  title,
  form,
  close,
  submit,
  children,
  button = "Save",
}) {
  const dialog = useRef(null);
  useEffect(() => {
    const el = dialog.current;
    el.showModal();
    return () => el.close();
  }, []);
  return (
    <dialog ref={dialog} aria-label={title} className="editor" onCancel={close}>
      <div className="bar">
        <h2>{title}</h2>
        <button type="button" aria-label="Close" onClick={close}>
          <XMarkIcon />
        </button>
      </div>
      <form
        onSubmit={(e) => {
          e.preventDefault();
          submit();
        }}
      >
        <div className="fields">{children}</div>
        <div className="actions">
          <button className="secondary" type="button" onClick={close}>
            Cancel
          </button>
          <button className="primary" disabled={form.processing}>
            {button}
          </button>
        </div>
      </form>
    </dialog>
  );
}

export function Grid({ records, headings, children, empty }) {
  return (
    <section className="panel">
      <div className="scroll">
        <table>
          <thead>
            <tr>
              {headings.map((h) => (
                <th key={h}>{h}</th>
              ))}
            </tr>
          </thead>
          <tbody>{children}</tbody>
        </table>
      </div>
      {!records.data.length && <p className="empty">{empty}</p>}
      <footer>
        <span>
          {records.from || 0}–{records.to || 0} of {records.total}
        </span>
        <div className="actions">
          {[
            ["Previous", records.prev_page_url],
            ["Next", records.next_page_url],
          ].map(([label, url]) =>
            url ? (
              <Link key={label} className="secondary" href={url}>
                {label}
              </Link>
            ) : (
              <button className="secondary" key={label} disabled>
                {label}
              </button>
            ),
          )}
        </div>
      </footer>
    </section>
  );
}
