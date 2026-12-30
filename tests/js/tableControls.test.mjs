import { test } from "node:test";
import assert from "node:assert/strict";
import { tableControls } from "../../resources/js/tableControls.js";

function setup(query, path) {
  const visits = [];
  const router = { get: (...args) => visits.push(args) };
  return { visits, ...tableControls(Object.freeze(query), router, path) };
}

test("changing status keeps My Tasks scoped and resets pagination", () => {
  const table = setup({ page: 3, name: "Printer" }, "/task/my-tasks");
  table.searchFieldChanged("status", "pending");
  assert.deepEqual(table.visits, [
    ["/task/my-tasks", { name: "Printer", status: "pending" }],
  ]);
});

test("sorting a project keeps its filters without mutating the original query", () => {
  const table = setup(
    { status: "completed", sort_field: "name", sort_direction: "asc", page: 2 },
    "/project/17",
  );
  table.sortChanged("name");
  table.sortChanged("due_date");
  assert.deepEqual(table.visits, [
    ["/project/17", { status: "completed", sort_field: "name", sort_direction: "desc" }],
    ["/project/17", { status: "completed", sort_field: "due_date", sort_direction: "asc" }],
  ]);
});

test("clearing a filter removes it, while unchanged values do not navigate", () => {
  const table = setup({ email: "demo", name: "Alex" }, "/user");
  table.searchFieldChanged("name", "Alex");
  table.searchFieldChanged("email", "");
  assert.deepEqual(table.visits, [["/user", { name: "Alex" }]]);
});

test("only Enter submits a keyboard search", () => {
  const table = setup({}, "/task");
  for (const key of ["a", "Escape", "Enter"]) {
    table.onKeyDown("name", { key, target: { value: "Audit" } });
  }
  assert.deepEqual(table.visits, [["/task", { name: "Audit" }]]);
});
