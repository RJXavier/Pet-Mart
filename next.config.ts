import type { NextConfig } from "next";

const nextConfig: NextConfig = {
  output: "export",
  images: { unoptimized: true },
  trailingSlash: true, // /admin/ exports as admin/index.html, served by any static host
  agentRules: false, // no generated AGENTS.md
  experimental: { agentUpgrade: false },
};

export default nextConfig;
