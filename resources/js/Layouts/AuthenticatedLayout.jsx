import { Link, usePage } from "@inertiajs/react";
import {
  Squares2X2Icon,
  FolderIcon,
  ClipboardDocumentCheckIcon,
  UsersIcon,
  CubeIcon,
  ChartBarIcon,
  ShieldCheckIcon,
  UserCircleIcon,
  ArrowRightOnRectangleIcon,
  ListBulletIcon,
  Square3Stack3DIcon,
} from "@heroicons/react/24/outline";
import "../../css/operations.css";

export default function AuthenticatedLayout({ header, children }) {
  const {
    auth: { user },
    flash,
    demo,
  } = usePage().props;
  const links = [
    ["dashboard", "Overview", Squares2X2Icon, true],
    ["task.myTasks", "My tasks", ClipboardDocumentCheckIcon, true],
    ["project.index", "Projects", FolderIcon, user.operate],
    ["task.index", "All tasks", ListBulletIcon, user.operate],
    ["employees.index", "Employees", UsersIcon, user.operate],
    ["inventory.index", "Inventory", CubeIcon, user.operate],
    ["reports.index", "Reports", ChartBarIcon, user.operate],
    ["user.index", "Accounts", ShieldCheckIcon, user.admin],
  ];
  const current = route().current();
  return (
    <div className="workspace">
      <aside className="rail">
        <Link href={route("dashboard")} className="brand">
          <Square3Stack3DIcon /> Meridian <small>ERP</small>
        </Link>
        <nav aria-label="Workspace">
          {links.map(([name, label, Icon, visible]) => {
            const active =
              current === name ||
              (name.endsWith(".index") &&
                current !== "task.myTasks" &&
                current?.startsWith(name.split(".")[0] + "."));
            return (
              visible && (
                <Link
                  key={name}
                  href={route(name)}
                  aria-current={active ? "page" : undefined}
                >
                  <Icon />
                  {label}
                </Link>
              )
            );
          })}
        </nav>
        <div className="account">
          <Link href={route("profile.edit")}>
            <UserCircleIcon />
            <span>
              {user.name}
              <small>{user.role}</small>
            </span>
          </Link>
          <Link
            method="post"
            as="button"
            href={route("logout")}
            title="Sign out"
            aria-label="Sign out"
          >
            <ArrowRightOnRectangleIcon />
          </Link>
        </div>
      </aside>
      <main className="content">
        {demo && <div className="notice">Demo · Fictional data only · <a href="/demo"><u>Switch role</u></a> · Sign out to reset</div>}
        {header && <header>{header}</header>}
        {flash?.success && (
          <div role="status" className="notice">
            {flash.success}
          </div>
        )}
        {children}
      </main>
    </div>
  );
}
