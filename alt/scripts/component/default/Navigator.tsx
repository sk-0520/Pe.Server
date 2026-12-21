import {
	Box,
	Drawer,
	IconButton,
	List,
	ListItem,
	ListItemButton,
	ListItemText,
	Typography,
} from "@mui/material";
import { useEffect, useState } from "react";
import type { JSX } from "react/jsx-runtime";
import { useSessionAccount } from "../../hooks/useSessionAccount";

interface NavigatorLink {
	readonly href: string;
	readonly label: string;
}

interface NavigatorLinksProps {
	readonly horizontal: boolean;
	readonly links: readonly NavigatorLink[];
	readonly onNavigate?: () => void;
}

function NavigatorLinks(props: NavigatorLinksProps): JSX.Element {
	const { horizontal, links, onNavigate } = props;

	return (
		<List
			component="ul"
			disablePadding
			sx={{
				display: "flex",
				flexDirection: horizontal ? "row" : "column",
				height: horizontal ? "100%" : "auto",
				margin: 0,
				padding: 0,
				listStyle: "none",
			}}
		>
			{links.map((link, index) => (
				<ListItem
					key={link.href}
					disablePadding
					sx={(theme) => ({
						width: horizontal ? "auto" : "100%",
						height: horizontal ? "100%" : "auto",
						borderTop:
							!horizontal && index > 0
								? `1px dotted ${theme.palette.text.primary}`
								: "none",
					})}
				>
					<ListItemButton
						component="a"
						href={link.href}
						onClick={onNavigate}
						sx={{
							height: horizontal ? "100%" : "auto",
							minHeight: horizontal ? 0 : "48px",
							padding: horizontal ? "0 16px" : "16px",
							color: "inherit",
							textDecoration: "none",
							justifyContent: horizontal ? "center" : "flex-end",
						}}
					>
						<ListItemText primary={link.label} />
					</ListItemButton>
				</ListItem>
			))}
		</List>
	);
}

export interface NavigatorProps {
	readonly isMobile: boolean;
}

export function Navigator(props: NavigatorProps): JSX.Element {
	const { isMobile } = props;
	const [isOpen, setIsOpen] = useState(false);
	const account = useSessionAccount();
	const links: NavigatorLink[] = [{ href: "/", label: "トップ" }];
	if (account === null) {
		links.push(
			{ href: "/account/login", label: "ログイン" },
			{ href: "/account/signup", label: "ユーザー登録" },
		);
	} else {
		links.push(
			account.level === "setup"
				? { href: "/management/setup", label: "セットアップ" }
				: { href: "/account/user", label: "ユーザー情報" },
		);
		if (account.level === "administrator") {
			links.push({ href: "/management", label: "管理" });
		}
		links.push({ href: "/account/logout", label: "ログアウト" });
	}

	useEffect(() => {
		if (!isMobile) {
			setIsOpen(false);
		}
	}, [isMobile]);

	if (isMobile) {
		return (
			<>
				<Box
					component="nav"
					aria-label="メインナビゲーション"
					sx={{
						position: "absolute",
						top: 0,
						right: 0,
						width: "40px",
						height: "40px",
					}}
				>
					<IconButton
						aria-label={
							isOpen ? "メニューを閉じる" : "メニューを開く"
						}
						aria-expanded={isOpen}
						aria-controls={isOpen ? "mobile-navigation" : undefined}
						onClick={() => setIsOpen((open) => !open)}
						sx={(theme) => ({
							width: "40px",
							height: "40px",
							padding: 0,
							borderRadius: "6px",
							backgroundColor: theme.palette.layout.menuHover,
						})}
					>
						<Typography
							component="span"
							sx={{ fontSize: "20px", lineHeight: 1 }}
						>
							{isOpen ? "✖" : "☰"}
						</Typography>
					</IconButton>
				</Box>
				<Drawer
					anchor="right"
					open={isOpen}
					onClose={() => setIsOpen(false)}
					sx={(theme) => ({
						"& .MuiDrawer-paper": {
							width: "min(320px, 85vw)",
							boxSizing: "border-box",
							padding: "16px",
							backgroundColor: theme.palette.layout.drawer,
							color: theme.palette.text.primary,
						},
					})}
				>
					<Box
						component="nav"
						id="mobile-navigation"
						aria-label="メインナビゲーション"
					>
						<NavigatorLinks
							horizontal={false}
							links={links}
							onNavigate={() => setIsOpen(false)}
						/>
					</Box>
				</Drawer>
			</>
		);
	}

	return (
		<Box
			component="nav"
			aria-label="メインナビゲーション"
			sx={{
				position: "absolute",
				top: "60px",
				right: 0,
				height: "60px",
				paddingRight: "32px",
			}}
		>
			<NavigatorLinks horizontal links={links} />
		</Box>
	);
}
