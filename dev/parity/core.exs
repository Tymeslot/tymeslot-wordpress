# Parity harness, Core side: renders each case in cases.json through
# Core's real embed_code/2. Run via run.sh.
alias TymeslotWeb.Live.Dashboard.EmbedSettings.Helpers
[path] = System.argv()
cases = path |> File.read!() |> Jason.decode!()
base = "https://x.test"
for {c, i} <- Enum.with_index(cases, 1) do
  addr = if c["page"], do: c["u"] <> "/" <> c["page"], else: c["u"]
  link_addr = if c["type"], do: addr <> "/" <> c["type"], else: addr
  o = %{username: addr, meeting_type: c["type"], base_url: base, booking_url: base <> "/" <> link_addr,
        layout: c["layout"], locale: c["locale"], theme: c["theme"], primary_color: c["primary_color"],
        initial_height: c["initial_height"], max_width: c["max_width"], profile: nil}
  IO.puts("=== #{i} #{c["mode"]}\n" <> Helpers.embed_code(c["mode"], o))
end
